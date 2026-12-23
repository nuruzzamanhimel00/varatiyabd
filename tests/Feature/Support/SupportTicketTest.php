<?php

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\SupportTicketCreated;
use App\Services\Support\AttachmentStorage;
use App\Services\Support\SupportTicketService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();
});

it('requires a signed-in approved account', function (string $method, string $url): void {
    $this->call($method, $url)->assertRedirect('/login');

    foreach (['pending', 'suspended', 'blocked', 'rejected'] as $state) {
        $this->actingAs(User::factory()->{$state}()->buyer()->create())->call($method, $url)->assertRedirect('/account/status');
    }
})->with([
    ['GET', '/support'],
    ['GET', '/support/create'],
    ['POST', '/support'],
    ['GET', '/support/1'],
    ['POST', '/support/1/reply'],
    ['POST', '/support/1/close'],
    ['GET', '/support/1/attachments/1'],
]);

describe('opening a ticket', function (): void {
    it('creates a ticket with a TKT-YYYY-NNNNN number and tells every active admin', function (): void {
        $admin = supportAdmin();
        $otherAdmin = supportAdmin();
        $suspended = User::factory()->suspended()->admin()->create();
        $member = supportMember();

        $this->actingAs($member)->post('/support', ticketPayload())
            ->assertRedirect('/support/'.(SupportTicket::query()->value('id') ?? 1))
            ->assertSessionHas('success');

        $ticket = SupportTicket::query()->sole();
        expect($ticket->number)->toBe(sprintf('TKT-%d-00001', now()->year))
            ->and($ticket->user_id)->toBe($member->id)
            ->and($ticket->status)->toBe(TicketStatus::Open)
            ->and($ticket->priority)->toBe(TicketPriority::Normal)
            ->and($ticket->assigned_admin_id)->toBeNull()
            ->and($ticket->last_reply_at)->not->toBeNull()
            ->and(ActivityLog::query()->where('action', 'support_ticket.created')->count())->toBe(1);

        Notification::assertSentTo([$admin, $otherAdmin], SupportTicketCreated::class);
        Notification::assertNotSentTo($suspended, SupportTicketCreated::class);
        Notification::assertNotSentTo($member, SupportTicketCreated::class);
        Notification::assertSentToTimes($admin, SupportTicketCreated::class, 1);
    });

    it('redirects to the English ticket page under /en', function (): void {
        $this->actingAs(supportMember())->withSession(['locale' => 'en'])->post('/en/support', ticketPayload())
            ->assertRedirect('/en/support/'.SupportTicket::query()->latest('id')->value('id'));
    });

    it('ignores priority, status and assignee sent by the member', function (): void {
        $admin = supportAdmin();

        $this->actingAs(supportMember())->post('/support', ticketPayload([
            'priority' => 'urgent',
            'status' => 'closed',
            'assigned_admin_id' => $admin->id,
            'user_id' => $admin->id,
        ]))->assertSessionHasNoErrors();

        $ticket = SupportTicket::query()->sole();
        expect($ticket->priority)->toBe(TicketPriority::Normal)
            ->and($ticket->status)->toBe(TicketStatus::Open)
            ->and($ticket->assigned_admin_id)->toBeNull()
            ->and($ticket->user_id)->not->toBe($admin->id);
    });

    it('validates the fields', function (array $override, string $field): void {
        $this->actingAs(supportMember())->post('/support', ticketPayload($override))->assertSessionHasErrors($field);

        expect(SupportTicket::query()->count())->toBe(0);
    })->with([
        'category missing' => [['category' => ''], 'category'],
        'category unknown' => [['category' => 'billing'], 'category'],
        'subject missing' => [['subject' => ''], 'subject'],
        'subject over 150' => [['subject' => str_repeat('a', 151)], 'subject'],
        'description short' => [['description' => 'short'], 'description'],
        'description over 5000' => [['description' => str_repeat('a', 5001)], 'description'],
        'property unknown' => [['property_id' => 99999], 'property_id'],
        'property not a number' => [['property_id' => 'abc'], 'property_id'],
    ]);

    it('references a public listing or the member\'s own, never someone else\'s draft', function (): void {
        $member = supportMember();
        $public = Property::factory()->approved()->create();
        $ownDraft = Property::factory()->create(['user_id' => $member->id, 'status' => 'draft']);
        $foreignDraft = Property::factory()->create(['status' => 'draft']);

        $this->actingAs($member)->post('/support', ticketPayload(['property_id' => $public->id]))->assertSessionHasNoErrors();
        $this->actingAs($member)->post('/support', ticketPayload(['property_id' => $ownDraft->id]))->assertSessionHasNoErrors();
        $this->actingAs($member)->post('/support', ticketPayload(['property_id' => $foreignDraft->id]))->assertSessionHasErrors('property_id');

        expect(SupportTicket::query()->count())->toBe(2);
    });

    it('prefills the listing from the query string only when the member may reference it', function (): void {
        $member = supportMember();
        $public = Property::factory()->approved()->create();
        $foreignDraft = Property::factory()->create(['status' => 'draft']);

        $this->actingAs($member)->get("/support/create?property={$public->id}")
            ->assertInertia(fn (Assert $page) => $page->component('dashboard/support/create')->where('property.id', $public->id));
        $this->actingAs($member)->get("/support/create?property={$foreignDraft->id}")
            ->assertInertia(fn (Assert $page) => $page->where('property', null));
    });

    it('allows at most five open tickets per member', function (): void {
        $member = supportMember();
        SupportTicket::factory()->count(5)->create(['user_id' => $member->id]);

        $this->actingAs($member)->post('/support', ticketPayload())->assertSessionHasErrors('form');

        expect(SupportTicket::query()->count())->toBe(5);
    });

    it('does not count resolved or closed tickets towards the cap', function (): void {
        $member = supportMember();
        SupportTicket::factory()->count(4)->create(['user_id' => $member->id]);
        SupportTicket::factory()->resolved()->create(['user_id' => $member->id]);
        SupportTicket::factory()->closed()->create(['user_id' => $member->id]);
        SupportTicket::factory()->waitingForUser()->create(['user_id' => $member->id]);

        $this->actingAs($member)->post('/support', ticketPayload())->assertSessionHasErrors('form');

        SupportTicket::query()->where('user_id', $member->id)->where('status', 'waiting_for_user')->update(['status' => 'closed']);

        $this->actingAs($member)->post('/support', ticketPayload())->assertSessionHasNoErrors();
    });

    it('counts the cap per member', function (): void {
        SupportTicket::factory()->count(5)->create(['user_id' => supportMember()->id]);

        $this->actingAs(supportMember())->post('/support', ticketPayload())->assertSessionHasNoErrors();
    });

    it('throttles ticket creation to ten a day', function (): void {
        $member = supportMember();
        RateLimiter::increment("support-tickets:day:{$member->id}", 86400, 10);

        $this->actingAs($member)->post('/support', ticketPayload())->assertSessionHasErrors('form');

        expect(SupportTicket::query()->count())->toBe(0);
    });

    it('opens the ticket page in both languages after creating', function (): void {
        $member = supportMember();
        $ticket = supportTicketFor($member);

        foreach (['/support', '/en/support'] as $prefix) {
            $this->actingAs($member)->get("{$prefix}/{$ticket->id}")->assertOk();
        }
    });
});

describe('ticket numbers', function (): void {
    it('are unique, sequential per year and zero padded', function (): void {
        $member = supportMember();
        $numbers = [];

        foreach (range(1, 4) as $_) {
            $ticket = app(SupportTicketService::class)->open($member, TicketCategory::Other, 'Subject here', 'A description long enough.');
            $numbers[] = $ticket->number;
            $ticket->update(['status' => TicketStatus::Closed]);
        }

        $year = now()->year;
        expect($numbers)->toBe(["TKT-{$year}-00001", "TKT-{$year}-00002", "TKT-{$year}-00003", "TKT-{$year}-00004"])
            ->and(SupportTicket::query()->distinct()->count('number'))->toBe(4);
    });

    it('restart for a new year and never repeat inside a year', function (): void {
        $member = supportMember();
        SupportTicket::factory()->create(['user_id' => $member->id, 'number' => 'TKT-2020-00007', 'year' => 2020, 'sequence' => 7]);

        $ticket = app(SupportTicketService::class)->open($member, TicketCategory::Other, 'Subject here', 'A description long enough.');

        expect($ticket->number)->toBe(sprintf('TKT-%d-00001', now()->year))
            ->and($ticket->sequence)->toBe(1);
    });

    it('enforce uniqueness in the database', function (): void {
        $member = supportMember();
        SupportTicket::factory()->create(['user_id' => $member->id, 'number' => 'TKT-2026-00001', 'year' => 2026, 'sequence' => 1]);

        expect(fn () => SupportTicket::factory()->create(['user_id' => $member->id, 'number' => 'TKT-2026-00002', 'year' => 2026, 'sequence' => 1]))
            ->toThrow(UniqueConstraintViolationException::class)
            ->and(fn () => SupportTicket::factory()->create(['user_id' => $member->id, 'number' => 'TKT-2026-00001', 'year' => 2026, 'sequence' => 9]))
            ->toThrow(UniqueConstraintViolationException::class);
    });

    it('retry with the next number when a concurrent request took the one we read', function (): void {
        $member = supportMember();
        SupportTicket::factory()->closed()->create(['user_id' => $member->id, 'number' => sprintf('TKT-%d-00001', now()->year), 'year' => now()->year, 'sequence' => 1]);

        // A service whose first read is stale: it still sees sequence 0 although the winner already saved 1.
        $service = new class(app(AttachmentStorage::class)) extends SupportTicketService
        {
            public int $reads = 0;

            protected function nextSequence(int $year): int
            {
                return ++$this->reads === 1 ? 1 : parent::nextSequence($year);
            }
        };

        $ticket = $service->open($member, TicketCategory::Other, 'Subject here', 'A description long enough.');

        expect($service->reads)->toBe(2)
            ->and($ticket->sequence)->toBe(2)
            ->and($ticket->number)->toBe(sprintf('TKT-%d-00002', now()->year))
            ->and(SupportTicket::query()->count())->toBe(2);
    });

    it('give up after repeated collisions without leaving files behind', function (): void {
        $member = supportMember();
        SupportTicket::factory()->closed()->create(['user_id' => $member->id, 'number' => sprintf('TKT-%d-00001', now()->year), 'year' => now()->year, 'sequence' => 1]);

        $service = new class(app(AttachmentStorage::class)) extends SupportTicketService
        {
            protected function nextSequence(int $year): int
            {
                return 1;
            }
        };

        expect(fn () => $service->open($member, TicketCategory::Other, 'Subject here', 'A description long enough.', null, [supportPng()]))
            ->toThrow(UniqueConstraintViolationException::class);

        expect(Storage::disk('local')->allFiles())->toBe([])
            ->and(SupportTicket::query()->count())->toBe(1);
    });
});

describe('ticket attachments', function (): void {
    it('stores up to three jpg, png or pdf files on the private disk', function (): void {
        $member = supportMember();

        $this->actingAs($member)->post('/support', ticketPayload([
            'attachments' => [supportPng('a.png'), supportPdf('b.pdf'), supportPng('c.png')],
        ]))->assertSessionHasNoErrors();

        $ticket = SupportTicket::query()->sole();
        $files = SupportTicketAttachment::query()->where('ticket_id', $ticket->id)->get();

        expect($files)->toHaveCount(3)
            ->and($files->pluck('message_id')->filter()->all())->toBe([])
            ->and($files->pluck('original_name')->sort()->values()->all())->toBe(['a.png', 'b.pdf', 'c.png']);

        foreach ($files as $file) {
            expect($file->disk)->toBe('local')
                ->and($file->path)->toStartWith("support/tickets/{$ticket->id}/");
            Storage::disk('local')->assertExists($file->path);
        }

        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('rejects a fourth file', function (): void {
        $this->actingAs(supportMember())->post('/support', ticketPayload([
            'attachments' => [supportPng('a.png'), supportPng('b.png'), supportPng('c.png'), supportPng('d.png')],
        ]))->assertSessionHasErrors('attachments');

        expect(SupportTicket::query()->count())->toBe(0);
    });

    it('rejects wrong types by content and oversized files', function (UploadedFile $file): void {
        $this->actingAs(supportMember())->post('/support', ticketPayload(['attachments' => [$file]]))->assertSessionHasErrors('attachments.0');

        expect(SupportTicket::query()->count())->toBe(0)
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    })->with([
        'php as png' => fn () => supportUpload('a.png', '<?php system($_GET["c"]);'),
        'html as pdf' => fn () => supportUpload('a.pdf', '<html><body onload=alert(1)>'),
        'zip' => fn () => supportUpload('a.zip', "PK\x03\x04".str_repeat('0', 100)),
        'gif' => fn () => supportUpload('a.gif', 'GIF89a'.str_repeat("\0", 40)),
        'png over 3 MB' => fn () => supportUpload('big.png', (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true).str_repeat("\0", 3 * 1024 * 1024 + 10)),
    ]);
});

describe('viewing tickets', function (): void {
    it('lists only the member\'s own tickets, newest activity first, with a status filter', function (): void {
        $member = supportMember();
        $other = supportMember();
        $old = supportTicketFor($member, ['last_reply_at' => now()->subDay()]);
        $new = supportTicketFor($member, ['last_reply_at' => now()]);
        $closed = SupportTicket::factory()->closed()->create(['user_id' => $member->id, 'last_reply_at' => now()->subDays(2)]);
        supportTicketFor($other);

        $this->actingAs($member)->get('/support')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/support/index')
            ->has('tickets.data', 3)
            ->where('tickets.data.0.id', $new->id)
            ->where('open_count', 2)
            ->where('max_open', 5));

        $this->actingAs($member)->get('/support?status=closed')->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $closed->id));

        $this->actingAs($member)->get('/support?status=bogus')->assertSessionHasErrors('status');

        expect($old->id)->not->toBe($new->id);
    });

    it('paginates the list', function (): void {
        $member = supportMember();
        SupportTicket::factory()->count(17)->closed()->create(['user_id' => $member->id]);

        $this->actingAs($member)->get('/support')->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 15)
            ->where('tickets.total', 17));
    });

    it('shows the thread without internal notes, admin names or other members\' data', function (): void {
        $member = supportMember();
        $admin = User::factory()->approved()->admin()->create(['name' => 'Secret Admin Name', 'email' => 'secret.admin@example.com']);
        $ticket = supportTicketFor($member, ['assigned_admin_id' => $admin->id]);
        SupportTicketMessage::factory()->create(['ticket_id' => $ticket->id, 'body' => 'Public member reply']);
        SupportTicketMessage::factory()->fromAdmin($admin)->create(['ticket_id' => $ticket->id, 'body' => 'Public staff reply']);
        SupportTicketMessage::factory()->internal()->create(['ticket_id' => $ticket->id, 'user_id' => $admin->id, 'body' => 'INTERNAL: member is a repeat complainer']);

        $response = $this->actingAs($member)->get("/support/{$ticket->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/support/show')
            ->has('messages', 2)
            ->where('messages.0.from', 'user')
            ->where('messages.1.from', 'staff')
            ->missing('messages.1.author_name')
            ->missing('messages.1.is_internal')
            ->missing('ticket.owner')
            ->missing('ticket.assignee_name')
            ->missing('ticket.assigned_admin_id'));

        $json = json_encode($response->inertiaProps());
        expect($json)->not->toContain('INTERNAL')
            ->and($json)->not->toContain('Secret Admin Name')
            ->and($json)->not->toContain('secret.admin@example.com');
    });

    it('hides the listing reference unless it is public or the member\'s own', function (): void {
        $member = supportMember();
        $hidden = Property::factory()->create(['status' => 'draft', 'title' => 'Hidden draft listing']);
        $ticket = supportTicketFor($member, ['property_id' => $hidden->id]);

        $this->actingAs($member)->get("/support/{$ticket->id}")->assertInertia(fn (Assert $page) => $page->where('ticket.property', null));
    });
});

describe('ownership (IDOR)', function (): void {
    it('answers 404 for another member\'s ticket on every endpoint', function (string $method, string $path): void {
        $owner = supportMember();
        $stranger = supportMember();
        $ticket = supportTicketFor($owner);
        $attachment = SupportTicketAttachment::factory()->create(['ticket_id' => $ticket->id]);
        Storage::disk('local')->put($attachment->path, 'png');

        $url = str_replace(['{ticket}', '{attachment}'], [(string) $ticket->id, (string) $attachment->id], $path);

        $this->actingAs($stranger)->call($method, $url, ['body' => 'Hello there friend'])->assertNotFound();

        expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
            ->and(SupportTicketMessage::query()->count())->toBe(0);
    })->with([
        ['GET', '/support/{ticket}'],
        ['POST', '/support/{ticket}/reply'],
        ['POST', '/support/{ticket}/close'],
        ['GET', '/support/{ticket}/attachments/{attachment}'],
    ]);

    it('lets the owner download their attachment as a forced download', function (): void {
        $owner = supportMember();
        $ticket = supportTicketFor($owner);
        $attachment = SupportTicketAttachment::factory()->create(['ticket_id' => $ticket->id, 'original_name' => 'receipt.png']);
        Storage::disk('local')->put($attachment->path, 'png-bytes');

        $response = $this->actingAs($owner)->get("/support/{$ticket->id}/attachments/{$attachment->id}")->assertOk();

        expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('receipt.png')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });

    it('does not serve an attachment through another ticket\'s URL', function (): void {
        $owner = supportMember();
        $mine = supportTicketFor($owner);
        $theirs = supportTicketFor(supportMember());
        $attachment = SupportTicketAttachment::factory()->create(['ticket_id' => $theirs->id]);
        Storage::disk('local')->put($attachment->path, 'png');

        $this->actingAs($owner)->get("/support/{$mine->id}/attachments/{$attachment->id}")->assertNotFound();
    });

    it('never serves files of an internal note to the owner, even with the right ids', function (): void {
        $owner = supportMember();
        $admin = supportAdmin();
        $ticket = supportTicketFor($owner);
        $note = SupportTicketMessage::factory()->internal()->create(['ticket_id' => $ticket->id, 'user_id' => $admin->id]);
        $attachment = SupportTicketAttachment::factory()->create(['ticket_id' => $ticket->id, 'message_id' => $note->id]);
        Storage::disk('local')->put($attachment->path, 'secret');

        $this->actingAs($owner)->get("/support/{$ticket->id}/attachments/{$attachment->id}")->assertNotFound();
        $this->actingAs($admin)->get("/admin/support-tickets/{$ticket->id}/attachments/{$attachment->id}")->assertOk();
    });

    it('answers 404 when the file is missing from disk', function (): void {
        $owner = supportMember();
        $ticket = supportTicketFor($owner);
        $attachment = SupportTicketAttachment::factory()->create(['ticket_id' => $ticket->id]);

        $this->actingAs($owner)->get("/support/{$ticket->id}/attachments/{$attachment->id}")->assertNotFound();
    });
});

describe('replying and closing', function (): void {
    it('lets the owner reply and keeps an open ticket open', function (): void {
        $member = supportMember();
        $ticket = supportTicketFor($member, ['last_reply_at' => now()->subDay()]);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'Any news on this please?'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $message = SupportTicketMessage::query()->sole();
        expect($message->user_id)->toBe($member->id)
            ->and($message->is_internal)->toBeFalse()
            ->and($ticket->refresh()->status)->toBe(TicketStatus::Open)
            ->and($ticket->last_reply_at->isToday())->toBeTrue();
    });

    it('takes a waiting ticket back to in progress when assigned, otherwise to open', function (bool $assigned, TicketStatus $expected): void {
        $member = supportMember();
        $ticket = SupportTicket::factory()->waitingForUser()->create([
            'user_id' => $member->id,
            'assigned_admin_id' => $assigned ? supportAdmin()->id : null,
        ]);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'Here is the information'])->assertSessionHasNoErrors();

        expect($ticket->refresh()->status)->toBe($expected);
    })->with([
        'assigned' => [true, TicketStatus::InProgress],
        'unassigned' => [false, TicketStatus::Open],
    ]);

    it('reopens a resolved ticket when the member replies', function (): void {
        $member = supportMember();
        $ticket = SupportTicket::factory()->resolved()->create(['user_id' => $member->id]);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'It is still broken for me'])->assertSessionHasNoErrors();

        expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
            ->and($ticket->closed_at)->toBeNull();
    });

    it('blocks replies on a closed ticket', function (): void {
        $member = supportMember();
        $ticket = SupportTicket::factory()->closed()->create(['user_id' => $member->id]);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'Hello again'])->assertForbidden();

        expect(SupportTicketMessage::query()->count())->toBe(0)
            ->and($ticket->refresh()->status)->toBe(TicketStatus::Closed);
    });

    it('validates the reply and its attachments', function (): void {
        $member = supportMember();
        $ticket = supportTicketFor($member);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => ''])->assertSessionHasErrors('body');
        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => str_repeat('a', 5001)])->assertSessionHasErrors('body');
        $this->actingAs($member)->post("/support/{$ticket->id}/reply", [
            'body' => 'With too many files',
            'attachments' => [supportPng('1.png'), supportPng('2.png'), supportPng('3.png'), supportPng('4.png')],
        ])->assertSessionHasErrors('attachments');
        $this->actingAs($member)->post("/support/{$ticket->id}/reply", [
            'body' => 'With a bad file',
            'attachments' => [supportUpload('a.png', '<?php echo 1;')],
        ])->assertSessionHasErrors('attachments.0');

        expect(SupportTicketMessage::query()->count())->toBe(0);
    });

    it('stores reply attachments against the message on the private disk', function (): void {
        $member = supportMember();
        $ticket = supportTicketFor($member);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", [
            'body' => 'Screenshot attached',
            'attachments' => [supportPng('shot.png'), supportPdf('proof.pdf')],
        ])->assertSessionHasNoErrors();

        $message = SupportTicketMessage::query()->sole();
        $files = SupportTicketAttachment::query()->where('message_id', $message->id)->get();

        expect($files)->toHaveCount(2);
        foreach ($files as $file) {
            Storage::disk('local')->assertExists($file->path);
        }
        expect(Storage::disk('public')->allFiles())->toBe([]);
    });

    it('lets the owner close their own ticket, once', function (): void {
        $member = supportMember();
        $ticket = supportTicketFor($member);

        $this->actingAs($member)->post("/support/{$ticket->id}/close")->assertSessionHas('success');

        expect($ticket->refresh()->status)->toBe(TicketStatus::Closed)
            ->and($ticket->closed_at)->not->toBeNull()
            ->and(ActivityLog::query()->where('action', 'support_ticket.status_changed')->count())->toBe(1);

        $this->actingAs($member)->post("/support/{$ticket->id}/close")->assertForbidden();
    });

    it('lets the owner close a resolved ticket', function (): void {
        $member = supportMember();
        $ticket = SupportTicket::factory()->resolved()->create(['user_id' => $member->id]);

        $this->actingAs($member)->post("/support/{$ticket->id}/close")->assertSessionHasNoErrors();

        expect($ticket->refresh()->status)->toBe(TicketStatus::Closed);
    });

    it('does not let an admin use the member close route on a ticket they do not own', function (): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/support/{$ticket->id}/close")->assertNotFound();
    });
});
