<?php

use App\Enums\ContactMessageStatus;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
});

it('keeps the contact inbox admin-only', function (string $method, string $url): void {
    $message = ContactMessage::factory()->create();
    $url = str_replace('{id}', (string) $message->id, $url);

    $this->call($method, $url)->assertRedirect('/admin/login');

    foreach ([supportMember(), User::factory()->approved()->seller()->create()] as $user) {
        $this->actingAs($user)->call($method, $url, ['status' => 'read'])->assertForbidden();
    }
})->with([
    ['GET', '/admin/contact-messages'],
    ['GET', '/admin/contact-messages/{id}'],
    ['PATCH', '/admin/contact-messages/{id}'],
    ['GET', '/admin/contact-messages/{id}/attachment'],
]);

it('lists messages with counts, a status filter and a search', function (): void {
    ContactMessage::factory()->create(['subject' => 'Billing question', 'name' => 'Nasrin']);
    ContactMessage::factory()->read()->create(['subject' => 'Photos not loading']);
    ContactMessage::factory()->archived()->create(['subject' => 'Old thing']);

    $admin = supportAdmin();

    $this->actingAs($admin)->get('/admin/contact-messages')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/contact-messages/index')
        ->has('messages.data', 3)
        ->where('counts.new', 1)
        ->where('counts.read', 1)
        ->where('counts.archived', 1));

    $this->actingAs($admin)->get('/admin/contact-messages?status=read')->assertInertia(fn (Assert $page) => $page
        ->has('messages.data', 1)
        ->where('messages.data.0.subject', 'Photos not loading'));

    $this->actingAs($admin)->get('/admin/contact-messages?q=nasrin')->assertInertia(fn (Assert $page) => $page
        ->has('messages.data', 1)
        ->where('messages.data.0.subject', 'Billing question'));

    $this->actingAs($admin)->get('/admin/contact-messages?status=bogus')->assertSessionHasErrors('status');
});

it('paginates the inbox', function (): void {
    ContactMessage::factory()->count(17)->create();

    $this->actingAs(supportAdmin())->get('/admin/contact-messages')->assertInertia(fn (Assert $page) => $page
        ->has('messages.data', 15)
        ->where('messages.total', 17));
});

it('marks a new message as read when an admin opens it', function (): void {
    $admin = supportAdmin();
    $message = ContactMessage::factory()->create();

    $this->actingAs($admin)->get("/admin/contact-messages/{$message->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/contact-messages/show')
        ->where('message.status', 'read')
        ->where('message.subject', $message->subject));

    $message->refresh();
    expect($message->status)->toBe(ContactMessageStatus::Read)
        ->and($message->handled_by)->toBe($admin->id)
        ->and($message->handled_at)->not->toBeNull()
        ->and(ActivityLog::query()->where('action', 'contact_message.status_changed')->count())->toBe(1);
});

it('lets an admin mark a message replied, archived or new again', function (ContactMessageStatus $status): void {
    $message = ContactMessage::factory()->read()->create();

    $this->actingAs(supportAdmin())->from('/admin/contact-messages/'.$message->id)
        ->patch("/admin/contact-messages/{$message->id}", ['status' => $status->value])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($message->refresh()->status)->toBe($status);
})->with([ContactMessageStatus::Replied, ContactMessageStatus::Archived, ContactMessageStatus::New]);

it('rejects an unknown status', function (): void {
    $message = ContactMessage::factory()->create();

    $this->actingAs(supportAdmin())->patch("/admin/contact-messages/{$message->id}", ['status' => 'deleted'])
        ->assertSessionHasErrors('status');
});

it('serves the attachment to admins as a forced download without sniffing', function (): void {
    $message = ContactMessage::factory()->withAttachment('proof.png')->create();
    Storage::disk('local')->put((string) $message->attachment_path, (string) base64_decode('iVBORw0KGgo=', true));

    $response = $this->actingAs(supportAdmin())->get("/admin/contact-messages/{$message->id}/attachment")->assertOk();

    expect($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('proof.png')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Type'))->toContain('image/png');
});

it('answers 404 when the message has no attachment or the file is gone', function (): void {
    $admin = supportAdmin();
    $plain = ContactMessage::factory()->create();
    $missing = ContactMessage::factory()->withAttachment()->create();

    $this->actingAs($admin)->get("/admin/contact-messages/{$plain->id}/attachment")->assertNotFound();
    $this->actingAs($admin)->get("/admin/contact-messages/{$missing->id}/attachment")->assertNotFound();
});

it('never exposes the stored path or the IP hash to the page', function (): void {
    $message = ContactMessage::factory()->withAttachment()->create();

    $response = $this->actingAs(supportAdmin())->get("/admin/contact-messages/{$message->id}")->assertOk();

    expect(json_encode($response->inertiaProps()))->not->toContain((string) $message->attachment_path)
        ->not->toContain((string) $message->ip_hash);
});

it('works under the English prefix too', function (): void {
    $message = ContactMessage::factory()->create();

    $this->actingAs(supportAdmin())->get("/en/admin/contact-messages/{$message->id}")->assertOk();
});
