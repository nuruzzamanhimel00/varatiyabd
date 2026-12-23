<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\ActivityLog;
use App\Models\SupportTicket;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\SupportTicketReplied;
use App\Notifications\SupportTicketStatusChanged;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
    Notification::fake();
});

it('keeps the support desk admin-only', function (string $method, string $url): void {
    $ticket = supportTicketFor(supportMember());
    $attachment = SupportTicketAttachment::factory()->create(['ticket_id' => $ticket->id]);
    $url = str_replace(['{ticket}', '{attachment}'], [(string) $ticket->id, (string) $attachment->id], $url);

    $this->call($method, $url)->assertRedirect('/admin/login');

    foreach ([supportMember(), $ticket->user, User::factory()->approved()->seller()->create()] as $user) {
        $this->actingAs($user)->call($method, $url, ['body' => 'Hello there', 'status' => 'closed', 'priority' => 'low', 'admin_id' => 1])->assertForbidden();
    }

    expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
        ->and(SupportTicketMessage::query()->count())->toBe(0);
})->with([
    ['GET', '/admin/support-tickets'],
    ['GET', '/admin/support-tickets/{ticket}'],
    ['POST', '/admin/support-tickets/{ticket}/reply'],
    ['POST', '/admin/support-tickets/{ticket}/note'],
    ['POST', '/admin/support-tickets/{ticket}/assign'],
    ['POST', '/admin/support-tickets/{ticket}/priority'],
    ['POST', '/admin/support-tickets/{ticket}/status'],
    ['GET', '/admin/support-tickets/{ticket}/attachments/{attachment}'],
]);

describe('the ticket queue', function (): void {
    it('lists every member\'s tickets with counts and paginates', function (): void {
        SupportTicket::factory()->count(16)->create();
        SupportTicket::factory()->resolved()->count(2)->create();

        $this->actingAs(supportAdmin())->get('/admin/support-tickets')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/support/index')
            ->has('tickets.data', 15)
            ->where('tickets.total', 18)
            ->where('counts.open', 16)
            ->where('counts.resolved', 2)
            ->has('admins')
            ->has('tickets.data.0.user_name'));
    });

    it('filters by status, priority, category, assignee and search', function (): void {
        $admin = supportAdmin();
        $other = supportAdmin();
        $a = SupportTicket::factory()->create(['subject' => 'Cannot upload photos', 'priority' => 'urgent', 'category' => 'technical_issue', 'assigned_admin_id' => $admin->id]);
        $b = SupportTicket::factory()->resolved()->create(['subject' => 'Fake flat in Uttara', 'priority' => 'low', 'category' => 'fake_listing', 'assigned_admin_id' => $other->id]);
        $c = SupportTicket::factory()->create(['subject' => 'Login loop', 'category' => 'login_issue']);

        $ids = fn (string $query): array => collect($this->actingAs($admin)->get("/admin/support-tickets?{$query}")->assertOk()->inertiaProps('tickets.data'))->pluck('id')->sort()->values()->all();

        expect($ids('status=resolved'))->toBe([$b->id])
            ->and($ids('priority=urgent'))->toBe([$a->id])
            ->and($ids('category=login_issue'))->toBe([$c->id])
            ->and($ids('assignee=me'))->toBe([$a->id])
            ->and($ids('assignee=none'))->toBe([$c->id])
            ->and($ids("assignee={$other->id}"))->toBe([$b->id])
            ->and($ids('q=uttara'))->toBe([$b->id])
            ->and($ids("q={$c->number}"))->toBe([$c->id])
            ->and($ids('q=%25'))->toBe([$a->id, $b->id, $c->id]);
    });

    it('rejects unknown filter values', function (string $query): void {
        $this->actingAs(supportAdmin())->get("/admin/support-tickets?{$query}")->assertSessionHasErrors();
    })->with(['status=bogus', 'priority=critical', 'category=billing', 'assignee=someone']);
});

describe('the thread', function (): void {
    it('shows internal notes, owner details and author names to admins', function (): void {
        $admin = User::factory()->approved()->admin()->create(['name' => 'Desk Admin']);
        $ticket = supportTicketFor(supportMember());
        SupportTicketMessage::factory()->internal()->create(['ticket_id' => $ticket->id, 'user_id' => $admin->id, 'body' => 'Checked the account']);

        $this->actingAs($admin)->get("/admin/support-tickets/{$ticket->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/support/show')
            ->has('messages', 1)
            ->where('messages.0.is_internal', true)
            ->where('messages.0.author_name', 'Desk Admin')
            ->where('ticket.owner.email', $ticket->user->email)
            ->has('reply_statuses', 4));
    });

    it('answers 404 for a missing ticket', function (): void {
        $this->actingAs(supportAdmin())->get('/admin/support-tickets/9999')->assertNotFound();
    });
});

describe('replying', function (): void {
    it('replies publicly, waits for the member, assigns the replier and notifies only the owner', function (): void {
        $admin = supportAdmin();
        $ticket = supportTicketFor(supportMember(), ['last_reply_at' => now()->subDay()]);

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Please try resetting your password.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $message = SupportTicketMessage::query()->sole();
        expect($message->is_internal)->toBeFalse()
            ->and($message->user_id)->toBe($admin->id)
            ->and($ticket->refresh()->status)->toBe(TicketStatus::WaitingForUser)
            ->and($ticket->assigned_admin_id)->toBe($admin->id)
            ->and($ticket->last_reply_at->isToday())->toBeTrue();

        Notification::assertSentTo($ticket->user, SupportTicketReplied::class);
        Notification::assertSentToTimes($ticket->user, SupportTicketReplied::class, 1);
        Notification::assertNotSentTo($admin, SupportTicketReplied::class);
    });

    it('keeps an existing assignee', function (): void {
        $assignee = supportAdmin();
        $ticket = SupportTicket::factory()->create(['assigned_admin_id' => $assignee->id]);

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Looking into it.'])->assertSessionHasNoErrors();

        expect($ticket->refresh()->assigned_admin_id)->toBe($assignee->id);
    });

    it('lets the admin choose the next status', function (string $status, TicketStatus $expected): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Done for now.', 'status' => $status])
            ->assertSessionHasNoErrors();

        expect($ticket->refresh()->status)->toBe($expected)
            ->and($ticket->closed_at !== null)->toBe($expected === TicketStatus::Closed);
    })->with([
        'in progress' => ['in_progress', TicketStatus::InProgress],
        'waiting' => ['waiting_for_user', TicketStatus::WaitingForUser],
        'resolved' => ['resolved', TicketStatus::Resolved],
        'closed' => ['closed', TicketStatus::Closed],
        'blank means waiting' => ['', TicketStatus::WaitingForUser],
    ]);

    it('does not accept open as a reply status', function (): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Hello there', 'status' => 'open'])
            ->assertSessionHasErrors('status');
    });

    it('moves a resolved ticket back to waiting when the admin replies', function (): void {
        $ticket = SupportTicket::factory()->resolved()->create();

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'One more thing to check.'])->assertSessionHasNoErrors();

        expect($ticket->refresh()->status)->toBe(TicketStatus::WaitingForUser);
    });

    it('blocks a reply on a closed ticket until it is reopened', function (): void {
        $ticket = SupportTicket::factory()->closed()->create();
        $admin = supportAdmin();

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Too late friend'])->assertForbidden();

        expect(SupportTicketMessage::query()->count())->toBe(0);
        Notification::assertNothingSent();

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'open'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Now it works'])->assertSessionHasNoErrors();
    });

    it('stores reply attachments privately and validates them', function (): void {
        $ticket = supportTicketFor(supportMember());
        $admin = supportAdmin();

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/reply", [
            'body' => 'Guide attached',
            'attachments' => [supportPdf('guide.pdf')],
        ])->assertSessionHasNoErrors();

        $file = SupportTicketAttachment::query()->sole();
        Storage::disk('local')->assertExists($file->path);
        expect($file->message_id)->not->toBeNull();

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/reply", [
            'body' => 'Bad file',
            'attachments' => [supportUpload('x.png', '<?php echo 1;')],
        ])->assertSessionHasErrors('attachments.0');
    });

    it('lets the member download an admin reply attachment', function (): void {
        $member = supportMember();
        $ticket = supportTicketFor($member);

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/reply", [
            'body' => 'Guide attached',
            'attachments' => [supportPdf('guide.pdf')],
        ])->assertSessionHasNoErrors();

        $file = SupportTicketAttachment::query()->sole();

        $this->actingAs($member)->get("/support/{$ticket->id}/attachments/{$file->id}")->assertOk();
    });
});

describe('internal notes', function (): void {
    it('saves a note without changing status, activity time or notifying anyone', function (): void {
        $ticket = SupportTicket::factory()->waitingForUser()->create(['last_reply_at' => now()->subDays(3)]);
        $before = $ticket->last_reply_at;

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/note", ['body' => 'Member sounded upset on the phone.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $note = SupportTicketMessage::query()->sole();
        expect($note->is_internal)->toBeTrue()
            ->and($ticket->refresh()->status)->toBe(TicketStatus::WaitingForUser)
            ->and($ticket->last_reply_at->equalTo($before))->toBeTrue();

        Notification::assertNothingSent();
    });

    it('works on a closed ticket', function (): void {
        $ticket = SupportTicket::factory()->closed()->create();

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/note", ['body' => 'Closed with a refund.'])->assertSessionHasNoErrors();

        expect(SupportTicketMessage::query()->where('is_internal', true)->count())->toBe(1);
    });

    it('ignores attachments on a note', function (): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/note", [
            'body' => 'Note with a file',
            'attachments' => [supportPng()],
        ])->assertSessionHasNoErrors();

        expect(SupportTicketAttachment::query()->count())->toBe(0)
            ->and(Storage::disk('local')->allFiles())->toBe([]);
    });

    it('requires text', function (): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/note", ['body' => ''])->assertSessionHasErrors('body');
    });
});

describe('assignment and priority', function (): void {
    it('assigns to the acting admin or another admin and logs it', function (): void {
        $me = supportAdmin();
        $colleague = supportAdmin();
        $ticket = supportTicketFor(supportMember());

        $this->actingAs($me)->post("/admin/support-tickets/{$ticket->id}/assign", ['admin_id' => $me->id])->assertSessionHasNoErrors();
        expect($ticket->refresh()->assigned_admin_id)->toBe($me->id);

        $this->actingAs($me)->post("/admin/support-tickets/{$ticket->id}/assign", ['admin_id' => $colleague->id])->assertSessionHasNoErrors();
        expect($ticket->refresh()->assigned_admin_id)->toBe($colleague->id)
            ->and(ActivityLog::query()->where('action', 'support_ticket.assigned')->count())->toBe(2);
    });

    it('refuses to assign to a non-admin, a suspended admin or a missing user', function (): void {
        $ticket = supportTicketFor(supportMember());
        $admin = supportAdmin();

        foreach ([supportMember()->id, User::factory()->suspended()->admin()->create()->id, 99999, 'abc', null] as $target) {
            $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/assign", ['admin_id' => $target])->assertSessionHasErrors('admin_id');
        }

        expect($ticket->refresh()->assigned_admin_id)->toBeNull();
    });

    it('sets the priority and logs it', function (): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/priority", ['priority' => 'urgent'])->assertSessionHasNoErrors();

        expect($ticket->refresh()->priority)->toBe(TicketPriority::Urgent)
            ->and(ActivityLog::query()->where('action', 'support_ticket.priority_changed')->count())->toBe(1);

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/priority", ['priority' => 'critical'])->assertSessionHasErrors('priority');
    });
});

describe('status changes', function (): void {
    it('resolves and closes with a notification to the owner', function (string $status, string $type): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/status", ['status' => $status])->assertSessionHasNoErrors();

        expect($ticket->refresh()->status->value)->toBe($status);
        Notification::assertSentTo($ticket->user, SupportTicketStatusChanged::class, fn (SupportTicketStatusChanged $notification): bool => $notification->type() === $type);
    })->with([
        'resolved' => ['resolved', 'support.ticket_resolved'],
        'closed' => ['closed', 'support.ticket_closed'],
    ]);

    it('sets closed_at on close and clears it on reopen', function (): void {
        $admin = supportAdmin();
        $ticket = supportTicketFor(supportMember());

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'closed']);
        expect($ticket->refresh()->closed_at)->not->toBeNull();

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'open']);
        expect($ticket->refresh()->status)->toBe(TicketStatus::Open)
            ->and($ticket->closed_at)->toBeNull();
    });

    it('does not notify for other statuses or for a no-op', function (): void {
        $admin = supportAdmin();
        $ticket = supportTicketFor(supportMember());

        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'waiting_for_user'])->assertSessionHasNoErrors();

        Notification::assertNothingSent();
        expect(ActivityLog::query()->where('action', 'support_ticket.status_changed')->count())->toBe(2);
    });

    it('does not notify twice when resolving an already resolved ticket', function (): void {
        $ticket = SupportTicket::factory()->resolved()->create();

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'resolved']);

        Notification::assertNothingSent();
    });

    it('rejects an unknown status', function (): void {
        $ticket = supportTicketFor(supportMember());

        $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/status", ['status' => 'deleted'])->assertSessionHasErrors('status');
    });

    it('lets a member reopen a ticket an admin resolved, by replying', function (): void {
        $member = supportMember();
        $ticket = SupportTicket::factory()->resolved()->create(['user_id' => $member->id]);

        $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'Still not working'])->assertSessionHasNoErrors();

        expect($ticket->refresh()->status)->toBe(TicketStatus::Open);
    });
});

it('works under the English prefix', function (): void {
    $ticket = supportTicketFor(supportMember());

    $this->actingAs(supportAdmin())->get("/en/admin/support-tickets/{$ticket->id}")->assertOk();
});
