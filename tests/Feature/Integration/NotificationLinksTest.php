<?php

use App\Enums\TicketStatus;
use App\Enums\UserStatus;
use App\Models\ContactMessage;
use App\Models\Place;
use App\Models\Property;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\AccountStatusNotification;
use App\Notifications\AccountVerifiedNotification;
use App\Notifications\BaseAppNotification;
use App\Notifications\ContactMessageReceived;
use App\Notifications\InquiryReceived;
use App\Notifications\PlaceSuggested;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Notifications\ReportDismissed;
use App\Notifications\ReportResolved;
use App\Notifications\ReviewNotification;
use App\Notifications\SavedSearchDigest;
use App\Notifications\SupportTicketCreated;
use App\Notifications\SupportTicketReplied;
use App\Notifications\SupportTicketStatusChanged;
use App\Notifications\SupportTicketUserReplied;
use App\Notifications\VisitRequestNotification;
use App\Services\Settings;
use App\Support\SellerUrl;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

beforeEach(function (): void {
    $this->withoutVite();
});

/**
 * One instance of every in-app notification, with who receives it and the
 * page it must open for that person.
 *
 * @return array<string, array{notification: BaseAppNotification, recipient: User, expect: ?string}>
 */
function integrationNotifications(): array
{
    $seller = User::factory()->approved()->seller()->create();
    $approvedListing = Property::factory()->approved()->create(['user_id' => $seller->id]);
    $rejectedListing = Property::factory()->rejected()->create(['user_id' => $seller->id]);
    $admin = User::factory()->approved()->admin()->create();
    $ticket = SupportTicket::factory()->create(['user_id' => $seller->id]);
    $contactMessage = ContactMessage::factory()->create();
    $place = Place::factory()->pending()->create();

    $cases = [
        InquiryReceived::class => [new InquiryReceived('Karim', 'Flat in Uttara'), $seller, '/my-inquiries?tab=received'],
        PropertyApprovedNotification::class => [new PropertyApprovedNotification($approvedListing->id, $approvedListing->title), $seller, "/properties/{$approvedListing->id}"],
        PropertyRejectedNotification::class => [new PropertyRejectedNotification($rejectedListing->id, $rejectedListing->title, 'Blurry photos'), $seller, "/my-properties/{$rejectedListing->id}/edit"],
        PropertyChangesRequestedNotification::class => [new PropertyChangesRequestedNotification($rejectedListing->id, $rejectedListing->title, 'Add a floor plan'), $seller, "/my-properties/{$rejectedListing->id}/edit"],
        PropertyExpiredNotification::class => [new PropertyExpiredNotification($approvedListing->id, $approvedListing->title), $seller, '/my-properties?status=expired'],
        ReportResolved::class => [new ReportResolved('Flat in Uttara'), $seller, null],
        ReportDismissed::class => [new ReportDismissed('Flat in Uttara'), $seller, null],
        SavedSearchDigest::class => [new SavedSearchDigest(1, 'Flat in Uttara', 3, ['Flat A'], '/properties?bedrooms=2'), $seller, '/properties?bedrooms=2'],
        AccountVerifiedNotification::class => [new AccountVerifiedNotification, $seller, '/dashboard'],
        SupportTicketCreated::class => [new SupportTicketCreated($ticket->id, $ticket->number, $ticket->subject), $admin, "/admin/support-tickets/{$ticket->id}"],
        SupportTicketUserReplied::class => [new SupportTicketUserReplied($ticket->id, $ticket->number, $ticket->subject), $admin, "/admin/support-tickets/{$ticket->id}"],
        SupportTicketReplied::class => [new SupportTicketReplied($ticket->id, $ticket->number, $ticket->subject), $seller, "/support/{$ticket->id}"],
        SupportTicketStatusChanged::class.':resolved' => [new SupportTicketStatusChanged($ticket->id, $ticket->number, $ticket->subject, TicketStatus::Resolved->value), $seller, "/support/{$ticket->id}"],
        SupportTicketStatusChanged::class.':closed' => [new SupportTicketStatusChanged($ticket->id, $ticket->number, $ticket->subject, TicketStatus::Closed->value), $seller, "/support/{$ticket->id}"],
        ContactMessageReceived::class => [new ContactMessageReceived($contactMessage->id, $contactMessage->subject), $admin, "/admin/contact-messages/{$contactMessage->id}"],
        PlaceSuggested::class => [new PlaceSuggested($place->id, 'Dhaka Medical College'), $admin, "/admin/places/{$place->id}/edit"],
    ];

    foreach (VisitRequestNotification::SELLER_EVENTS as $event) {
        $cases[VisitRequestNotification::class.":{$event}"] = [new VisitRequestNotification($event, 'Karim', 'Flat in Uttara'), $seller, '/my-visits?tab=received'];
    }

    foreach (VisitRequestNotification::BUYER_EVENTS as $event) {
        $cases[VisitRequestNotification::class.":{$event}"] = [new VisitRequestNotification($event, 'Rahim', 'Flat in Uttara'), $seller, '/my-visits?tab=sent'];
    }

    $profile = SellerUrl::url($seller, false, 'bn');
    $cases[ReviewNotification::class.':received'] = [new ReviewNotification('received', 'Karim C.', null, '/my-reviews'), $seller, '/my-reviews'];

    foreach (['approved', 'rejected', 'warned'] as $event) {
        $cases[ReviewNotification::class.":{$event}"] = [new ReviewNotification($event, 'Rahim U.', 'Reason', $profile), $seller, $profile];
    }

    $events = [
        'approved' => ['approved', '/dashboard'],
        'reactivated' => ['approved', '/dashboard'],
        'rejected' => ['rejected', '/account/status'],
        'suspended' => ['suspended', '/account/status'],
        'blocked' => ['blocked', '/account/status'],
    ];

    foreach ($events as $event => [$state, $url]) {
        $cases[AccountStatusNotification::class.":{$event}"] = [
            new AccountStatusNotification($event, 'Reason'),
            User::factory()->{$state}()->create(),
            $url,
        ];
    }

    return array_map(
        fn (array $case): array => ['notification' => $case[0], 'recipient' => $case[1], 'expect' => $case[2]],
        $cases,
    );
}

/**
 * @return array<int, class-string<BaseAppNotification>>
 */
function integrationNotificationClasses(): array
{
    $classes = [];

    foreach (glob(app_path('Notifications/*.php')) ?: [] as $file) {
        $class = 'App\\Notifications\\'.basename($file, '.php');
        $reflection = new ReflectionClass($class);

        if (! $reflection->isAbstract() && $reflection->isSubclassOf(BaseAppNotification::class)) {
            $classes[] = $class;
        }
    }

    return $classes;
}

function integrationMatchesRoute(string $path): bool
{
    try {
        app('router')->getRoutes()->match(Request::create($path));

        return true;
    } catch (NotFoundHttpException) {
        return false;
    }
}

it('covers every in-app notification class in this test', function (): void {
    $covered = array_map(fn (string $key): string => explode(':', $key)[0], array_keys(integrationNotifications()));

    expect($covered)->toContain(...integrationNotificationClasses());
});

it('produces a url that matches a registered route, in both languages', function (): void {
    foreach (integrationNotifications() as $name => $case) {
        $data = $case['notification']->toArray($case['recipient']);

        expect($data['url'])->toBe($case['expect'], $name);

        if ($data['url'] === null) {
            continue;
        }

        $path = (string) parse_url($data['url'], PHP_URL_PATH);

        expect(integrationMatchesRoute($path))->toBeTrue("{$name}: {$data['url']} matches no route");
        expect(integrationMatchesRoute('/en'.$path))->toBeTrue("{$name}: /en{$data['url']} matches no route");
    }
});

it('opens a real page for the recipient', function (): void {
    // The review pages only exist while the (default-off) module is on.
    app(Settings::class)->update('reviews', ['enabled' => true]);

    foreach (integrationNotifications() as $name => $case) {
        $url = $case['notification']->toArray($case['recipient'])['url'];

        if ($url === null) {
            continue;
        }

        $response = $this->actingAs($case['recipient'])->get($url);
        $status = $response->getStatusCode();

        if ($case['recipient']->status === UserStatus::Blocked) {
            // Blocked accounts are signed out by the status screen by design.
            expect($response->headers->get('Location'))->toContain('/login');

            continue;
        }

        expect($status)->toBeIn([200, 301], "{$name}: GET {$url} answered {$status}");
    }
});

it('links an approved-listing notification to a page that finally resolves to the listing', function (): void {
    $seller = User::factory()->approved()->seller()->create();
    $property = Property::factory()->approved()->create(['user_id' => $seller->id]);
    $url = (new PropertyApprovedNotification($property->id, $property->title))->toArray($seller)['url'];

    $this->actingAs($seller)->get((string) $url)
        ->assertRedirect("/properties/{$property->id}-{$property->slug}");
});
