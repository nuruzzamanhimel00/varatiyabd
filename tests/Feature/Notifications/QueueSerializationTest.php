<?php

use App\Notifications\InquiryReceived;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Notifications\ReportDismissed;
use App\Notifications\ReportResolved;

/**
 * A queued notification is serialised and later unserialised in the
 * worker. Subclasses must survive that round trip (a readonly property
 * promoted in the parent constructor does not).
 */
it('survives a queue serialisation round trip', function (object $notification) {
    $restored = unserialize(serialize($notification));

    expect($restored)->toBeInstanceOf($notification::class)
        ->and($restored->type())->toBe($notification->type());
})->with([
    'approved' => fn () => new PropertyApprovedNotification(1, 'Flat', null),
    'rejected' => fn () => new PropertyRejectedNotification(1, 'Flat', 'Bad photos'),
    'changes requested' => fn () => new PropertyChangesRequestedNotification(1, 'Flat', 'Add rent'),
    'expired' => fn () => new PropertyExpiredNotification(1, 'Flat', null),
    'report resolved' => fn () => new ReportResolved('Flat'),
    'report dismissed' => fn () => new ReportDismissed('Flat'),
    'inquiry' => fn () => new InquiryReceived('Rahim', 'Flat'),
]);
