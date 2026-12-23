<?php

use App\Enums\EmailCategory;
use App\Notifications\ReviewNotification;
use App\Support\Email\EmailTemplateCatalog;

require_once __DIR__.'/Helpers.php';

it('is in the email template catalog for every event', function (): void {
    foreach (ReviewNotification::EVENTS as $event) {
        expect(EmailTemplateCatalog::has('review.'.$event))->toBeTrue();
    }
});

it('stores translation keys and a display name, never the review text', function (): void {
    $seller = reviewSeller();
    $notification = new ReviewNotification('rejected', 'Karim C.', 'Contains a phone number.', '/sellers/1');

    $payload = $notification->toArray($seller);

    expect($payload['type'])->toBe('review.rejected')
        ->and($payload['title_key'])->toBe('notifications.review.rejected.title')
        ->and($payload['params'])->toEqual(['person' => 'Karim C.', 'reason' => 'Contains a phone number.'])
        ->and($payload['url'])->toBe('/sellers/1');
});

it('renders a mail in both languages and respects the email preference category', function (string $locale): void {
    app()->setLocale($locale);
    $seller = reviewSeller(['locale' => $locale]);
    $mail = (new ReviewNotification('received', 'Karim C.', null, '/my-reviews'))->toMail($seller);

    expect($mail->subject)->toBe(__('reviews.mail.received.subject', [], $locale))
        ->and($mail->introLines[0])->toContain('Karim C.')
        ->and($mail->actionUrl)->toContain('/my-reviews');

    expect((new ReviewNotification('received', 'x'))->category())->toBe(EmailCategory::Inquiries);
})->with(['bn', 'en']);

it('has every translation the module needs in both languages', function (): void {
    foreach (['en', 'bn'] as $locale) {
        foreach (ReviewNotification::EVENTS as $event) {
            expect(__('reviews.mail.'.$event.'.subject', [], $locale))->not->toStartWith('reviews.');
        }
    }
});
