<?php

use App\Enums\InquiryContactType;
use App\Enums\InquiryStatus;
use App\Models\ActivityLog;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use App\Notifications\InquiryReceived;
use App\Services\ContactReveal;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/Helpers.php';

beforeEach(function (): void {
    Notification::fake();
});

it('reveals the listing phone, records an inquiry and notifies the owner', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();

    $this->actingAs($buyer)
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated()
        ->assertJson(['contact_type' => 'call', 'created' => true, 'number' => '01711111111', 'whatsapp_url' => null]);

    $inquiry = Inquiry::query()->sole();

    expect($inquiry->buyer_id)->toBe($buyer->id)
        ->and($inquiry->seller_id)->toBe($property->user_id)
        ->and($inquiry->property_id)->toBe($property->id)
        ->and($inquiry->contact_type)->toBe(InquiryContactType::Call)
        ->and($inquiry->status)->toBe(InquiryStatus::New)
        ->and($inquiry->message)->toBeNull();

    Notification::assertSentTo($property->owner, InquiryReceived::class);
});

it('returns a wa.me link for WhatsApp and prefers the listing WhatsApp number', function (): void {
    $property = engagementListing(['whatsapp_number' => '01655555555']);

    $this->actingAs(engagementBuyer())
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'whatsapp'])
        ->assertCreated()
        ->assertJson(['number' => '01655555555', 'whatsapp_url' => 'https://wa.me/8801655555555']);
});

it('falls back to the owner profile phone when the listing has none', function (): void {
    $property = engagementListing(['contact_phone' => null]);

    $this->actingAs(engagementBuyer())
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated()
        ->assertJson(['number' => $property->owner->phone]);
});

it('hides the phone when the owner turned it off but still accepts messages', function (): void {
    $property = engagementListing(['show_phone' => false, 'whatsapp_number' => null]);
    $buyer = engagementBuyer();

    $this->actingAs($buyer)
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('contact_type');

    $this->actingAs($buyer)
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'whatsapp'])
        ->assertUnprocessable();

    $this->actingAs($buyer)
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'form', 'message' => 'Is it still available?'])
        ->assertCreated()
        ->assertJsonMissingPath('number');

    expect(Inquiry::query()->count())->toBe(1);
});

it('sends a message through the form without returning any number', function (): void {
    $property = engagementListing();

    $response = $this->actingAs(engagementBuyer())
        ->postJson(route('inquiries.store', $property), [
            'contact_type' => 'form',
            'message' => 'I would like to visit on Friday.',
        ])
        ->assertCreated()
        ->assertJsonMissingPath('number')
        ->assertJsonMissingPath('whatsapp_url');

    expect($response->getContent())->not->toContain('01711111111')
        ->and(Inquiry::query()->sole()->message)->toBe('I would like to visit on Friday.');
});

it('validates the contact type and the message', function (array $payload, string $field): void {
    $property = engagementListing();

    $this->actingAs(engagementBuyer())
        ->postJson(route('inquiries.store', $property), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Inquiry::query()->count())->toBe(0);
})->with([
    'missing type' => [[], 'contact_type'],
    'bad type' => [['contact_type' => 'sms'], 'contact_type'],
    'form without message' => [['contact_type' => 'form'], 'message'],
    'too short' => [['contact_type' => 'form', 'message' => 'hi'], 'message'],
    'too long' => [['contact_type' => 'form', 'message' => str_repeat('a', 1001)], 'message'],
]);

it('requires a signed-in approved account', function (): void {
    $property = engagementListing();

    $this->post(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertRedirect('/login');

    foreach (['pending', 'rejected', 'suspended', 'blocked'] as $state) {
        $response = $this->actingAs(User::factory()->{$state}()->create())
            ->postJson(route('inquiries.store', $property), ['contact_type' => 'call']);

        expect($response->getContent())->not->toContain('01711111111');
        $response->assertForbidden();

        $this->post(route('inquiries.store', $property), ['contact_type' => 'call'])
            ->assertRedirect('/account/status');
    }

    expect(Inquiry::query()->count())->toBe(0);
});

it('only works for publicly visible listings', function (string $state): void {
    $owner = User::factory()->approved()->seller()->create();

    $property = match ($state) {
        'pending' => Property::factory()->pending()->create(['user_id' => $owner->id]),
        'draft' => Property::factory()->draft()->create(['user_id' => $owner->id]),
        'rented' => Property::factory()->rented()->create(['user_id' => $owner->id]),
        'expired' => Property::factory()->expired()->create(['user_id' => $owner->id]),
        'lapsed' => Property::factory()->lapsed()->create(['user_id' => $owner->id]),
        'suspended owner' => Property::factory()->approved()->create([
            'user_id' => User::factory()->suspended()->seller()->create()->id,
        ]),
        'deleted' => tap(Property::factory()->approved()->create(['user_id' => $owner->id]))->delete(),
    };

    $this->actingAs(engagementBuyer())
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertNotFound();

    expect(Inquiry::query()->count())->toBe(0);
})->with(['pending', 'draft', 'rented', 'expired', 'lapsed', 'suspended owner', 'deleted']);

it('does not let owners contact themselves', function (): void {
    $property = engagementListing();

    $this->actingAs($property->owner)
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertForbidden();

    expect(Inquiry::query()->count())->toBe(0);
});

it('limits new inquiries to five per hour and answers 429 with Retry-After', function (): void {
    $buyer = engagementBuyer();

    foreach (range(1, 5) as $ignored) {
        $this->actingAs($buyer)
            ->postJson(route('inquiries.store', engagementListing()), ['contact_type' => 'call'])
            ->assertCreated();
    }

    $response = $this->actingAs($buyer)
        ->postJson(route('inquiries.store', engagementListing()), ['contact_type' => 'call'])
        ->assertStatus(429)
        ->assertJsonStructure(['message']);

    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)
        ->and(Inquiry::query()->count())->toBe(5);

    $this->travel(61)->minutes();

    $this->actingAs($buyer)
        ->postJson(route('inquiries.store', engagementListing()), ['contact_type' => 'call'])
        ->assertCreated();
});

it('returns the same number for a repeat reveal within a day without a second inquiry', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated();

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertOk()
        ->assertJson(['created' => false, 'number' => '01711111111']);

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'whatsapp'])
        ->assertOk()
        ->assertJson(['created' => false]);

    expect(Inquiry::query()->count())->toBe(1);
    Notification::assertSentToTimes($property->owner, InquiryReceived::class, 1);

    $this->travel(25)->hours();

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated();

    expect(Inquiry::query()->count())->toBe(2);
});

it('does not let duplicate reveals use up the hourly allowance', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing();

    foreach (range(1, 8) as $ignored) {
        $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
            ->assertSuccessful();
    }

    $this->actingAs($buyer)->postJson(route('inquiries.store', engagementListing()), ['contact_type' => 'call'])
        ->assertCreated();
});

it('allows one message per listing per day', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();
    $payload = ['contact_type' => 'form', 'message' => 'Is the flat still available?'];

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), $payload)->assertCreated();

    $response = $this->actingAs($buyer)->postJson(route('inquiries.store', $property), $payload)
        ->assertStatus(429);

    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)
        ->and(Inquiry::query()->count())->toBe(1);
});

it('keeps phone numbers and the message out of the owner notification', function (): void {
    $property = engagementListing();
    $buyer = engagementBuyer();
    $buyer->forceFill(['phone' => '01322222222'])->save();

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), [
        'contact_type' => 'form',
        'message' => 'Please call me on 01322222222 about the flat.',
    ])->assertCreated();

    Notification::assertSentTo($property->owner, InquiryReceived::class, function (InquiryReceived $notification) use ($property): bool {
        $payload = json_encode($notification->toArray($property->owner), JSON_THROW_ON_ERROR);
        $mail = $notification->toMail($property->owner);
        $rendered = implode(' ', array_map('strval', [...$mail->introLines, $mail->subject, $mail->actionUrl]));

        expect($payload)->toContain('inquiry.received')
            ->toContain('Karim')
            ->not->toContain('Hossain')
            ->not->toContain('01322222222')
            ->not->toContain('01711111111')
            ->not->toContain('Please call me');
        expect($rendered)->toContain('Karim')
            ->not->toContain('Hossain')
            ->not->toContain('01322222222')
            ->not->toContain('Please call me');

        return $notification->type() === 'inquiry.received'
            && str_contains((string) $notification->toArray($property->owner)['url'], '/my-inquiries');
    });
});

it('strips markup from messages', function (): void {
    $property = engagementListing();

    $this->actingAs(engagementBuyer())->postJson(route('inquiries.store', $property), [
        'contact_type' => 'form',
        'message' => '<script>alert(1)</script>Is it available next month?',
    ])->assertCreated();

    expect(Inquiry::query()->sole()->message)->not->toContain('<script>');
});

it('lists the contact methods an owner offers', function (): void {
    $service = app(ContactReveal::class);

    $all = engagementListing(['whatsapp_number' => '01655555555']);
    $none = engagementListing(['contact_phone' => null, 'show_phone' => false, 'whatsapp_number' => null]);

    expect(array_map(fn ($type) => $type->value, $service->availableTypes($all)))->toBe(['call', 'whatsapp', 'form'])
        ->and(array_map(fn ($type) => $type->value, $service->availableTypes($none)))->toBe(['form']);
});

it('records a reveal in the activity log without the number', function (): void {
    $property = engagementListing();

    $this->actingAs(engagementBuyer())
        ->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated();

    $log = ActivityLog::query()->where('action', 'inquiry.contact_revealed')->sole();

    expect(json_encode($log->properties))->not->toContain('01711111111')
        ->and($log->properties)->toMatchArray(['property_id' => $property->id, 'contact_type' => 'call']);
});

it('works under the English prefix too', function (): void {
    $property = engagementListing();

    $this->actingAs(engagementBuyer())
        ->postJson(route('en.inquiries.store', $property), ['contact_type' => 'call'])
        ->assertCreated()
        ->assertJson(['number' => '01711111111']);
});

it('still returns a wa.me link when WhatsApp is revealed after a call the same day', function (): void {
    $buyer = engagementBuyer();
    $property = engagementListing(['whatsapp_number' => '01655555555']);

    $this->actingAs($buyer)->postJson(route('inquiries.store', $property), ['contact_type' => 'call'])->assertSuccessful();

    $this->postJson(route('inquiries.store', $property), ['contact_type' => 'whatsapp'])
        ->assertSuccessful()
        ->assertJson(['number' => '01655555555', 'whatsapp_url' => 'https://wa.me/8801655555555']);
});
