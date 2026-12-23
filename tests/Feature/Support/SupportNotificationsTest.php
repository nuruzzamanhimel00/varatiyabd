<?php

use App\Models\SupportTicket;
use App\Notifications\ContactMessageReceived;
use App\Notifications\SupportTicketCreated;
use App\Notifications\SupportTicketReplied;
use App\Notifications\SupportTicketStatusChanged;
use App\Notifications\SupportTicketUserReplied;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    Storage::fake('local');
});

it('survives a queue serialisation round trip', function (object $notification): void {
    $restored = unserialize(serialize($notification));

    expect($restored)->toBeInstanceOf($notification::class)
        ->and($restored->type())->toBe($notification->type());
})->with([
    'ticket created' => fn () => new SupportTicketCreated(1, 'TKT-2026-00001', 'Subject'),
    'ticket replied' => fn () => new SupportTicketReplied(1, 'TKT-2026-00001', 'Subject'),
    'user replied' => fn () => new SupportTicketUserReplied(1, 'TKT-2026-00001', 'Subject'),
    'resolved' => fn () => new SupportTicketStatusChanged(1, 'TKT-2026-00001', 'Subject', 'resolved'),
    'closed' => fn () => new SupportTicketStatusChanged(1, 'TKT-2026-00001', 'Subject', 'closed'),
    'contact' => fn () => new ContactMessageReceived(1, 'Subject'),
]);

it('has a title and body in both front-end dictionaries for every type', function (object $notification): void {
    foreach (['bn', 'en'] as $locale) {
        $dictionary = json_decode((string) file_get_contents(resource_path("js/i18n/modules/support.{$locale}.json")), true);

        expect($dictionary)->toHaveKeys(["notifications.{$notification->type()}.title", "notifications.{$notification->type()}.body"]);
    }
})->with([
    'ticket created' => fn () => new SupportTicketCreated(1, 'TKT-2026-00001', 'Subject'),
    'ticket replied' => fn () => new SupportTicketReplied(1, 'TKT-2026-00001', 'Subject'),
    'user replied' => fn () => new SupportTicketUserReplied(1, 'TKT-2026-00001', 'Subject'),
    'resolved' => fn () => new SupportTicketStatusChanged(1, 'TKT-2026-00001', 'Subject', 'resolved'),
    'closed' => fn () => new SupportTicketStatusChanged(1, 'TKT-2026-00001', 'Subject', 'closed'),
    'contact' => fn () => new ContactMessageReceived(1, 'Subject'),
]);

it('points every notification at an existing page and carries no message text', function (object $notification, string $url): void {
    $notifiable = supportMember();
    $data = $notification->toArray($notifiable);

    expect($data['url'])->toBe($url)
        ->and(json_encode($data))->not->toContain('password');
})->with([
    'ticket created' => [fn () => new SupportTicketCreated(7, 'TKT-2026-00007', 'Subject'), '/admin/support-tickets/7'],
    'ticket replied' => [fn () => new SupportTicketReplied(7, 'TKT-2026-00007', 'Subject'), '/support/7'],
    'user replied' => [fn () => new SupportTicketUserReplied(7, 'TKT-2026-00007', 'Subject'), '/admin/support-tickets/7'],
    'resolved' => [fn () => new SupportTicketStatusChanged(7, 'TKT-2026-00007', 'Subject', 'resolved'), '/support/7'],
    'contact' => [fn () => new ContactMessageReceived(7, 'Subject'), '/admin/contact-messages/7'],
]);

it('renders the emails in Bangla and English', function (object $notification): void {
    $notifiable = supportMember();

    app()->setLocale('en');
    $english = $notification->toMail($notifiable)->subject;
    app()->setLocale('bn');
    $bangla = $notification->toMail($notifiable)->subject;

    expect($english)->not->toBe($bangla)
        ->and($english)->not->toStartWith('support.')
        ->and($bangla)->not->toStartWith('support.');
})->with([
    'ticket created' => fn () => new SupportTicketCreated(1, 'TKT-2026-00001', 'Subject'),
    'ticket replied' => fn () => new SupportTicketReplied(1, 'TKT-2026-00001', 'Subject'),
    'user replied' => fn () => new SupportTicketUserReplied(1, 'TKT-2026-00001', 'Subject'),
    'resolved' => fn () => new SupportTicketStatusChanged(1, 'TKT-2026-00001', 'Subject', 'resolved'),
    'closed' => fn () => new SupportTicketStatusChanged(1, 'TKT-2026-00001', 'Subject', 'closed'),
    'contact' => fn () => new ContactMessageReceived(1, 'Subject'),
]);

it('tells the assigned admin about a member reply, and nobody else', function (): void {
    Notification::fake();
    $assignee = supportAdmin();
    $otherAdmin = supportAdmin();
    $member = supportMember();
    $ticket = supportTicketFor($member, ['assigned_admin_id' => $assignee->id]);

    $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'Any update on this?'])->assertSessionHasNoErrors();

    Notification::assertSentTo($assignee, SupportTicketUserReplied::class);
    Notification::assertNotSentTo($otherAdmin, SupportTicketUserReplied::class);
    Notification::assertNotSentTo($member, SupportTicketUserReplied::class);
    Notification::assertCount(1);
});

it('sends nothing for a member reply on an unassigned ticket', function (): void {
    Notification::fake();
    $member = supportMember();
    $ticket = supportTicketFor($member);

    $this->actingAs($member)->post("/support/{$ticket->id}/reply", ['body' => 'Anyone there at all?'])->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

it('stores real in-app notifications for admins and the owner', function (): void {
    $admin = supportAdmin();
    $member = supportMember();

    $this->actingAs($member)->post('/support', ticketPayload(['subject' => 'Cannot sign in']))->assertSessionHasNoErrors();
    $ticket = SupportTicket::query()->sole();

    $created = $admin->notifications()->sole();
    expect($created->data['type'])->toBe('support.ticket_created')
        ->and($created->data['title_key'])->toBe('notifications.support.ticket_created.title')
        ->and($created->data['params'])->toBe(['number' => $ticket->number, 'subject' => 'Cannot sign in'])
        ->and($created->data['url'])->toBe("/admin/support-tickets/{$ticket->id}");

    $this->actingAs($admin)->post("/admin/support-tickets/{$ticket->id}/reply", ['body' => 'Try the reset link.'])->assertSessionHasNoErrors();

    $reply = $member->notifications()->sole();
    expect($reply->data['type'])->toBe('support.ticket_replied')
        ->and($reply->data['url'])->toBe("/support/{$ticket->id}")
        ->and(json_encode($reply->data))->not->toContain('Try the reset link');
});

it('does not notify the owner about an admin\'s internal note', function (): void {
    Notification::fake();
    $ticket = supportTicketFor(supportMember());

    $this->actingAs(supportAdmin())->post("/admin/support-tickets/{$ticket->id}/note", ['body' => 'Private remark here'])->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});
