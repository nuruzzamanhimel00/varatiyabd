<?php

use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;

it('describes each listing notification', function (string $class, string $type, string $url): void {
    $notification = new $class(42, 'Flat in Uttara', 'because');
    $payload = $notification->toArray(new stdClass);

    expect($notification->type())->toBe($type)
        ->and($payload['type'])->toBe($type)
        ->and($payload['title_key'])->toBe("notifications.{$type}.title")
        ->and($payload['body_key'])->toBe("notifications.{$type}.body")
        ->and($payload['url'])->toBe($url)
        ->and($payload['params'])->toBe(['title' => 'Flat in Uttara', 'reason' => 'because'])
        ->and($notification->via(new stdClass))->toBe(['database', 'mail']);
})->with([
    'approved' => [PropertyApprovedNotification::class, 'property.approved', '/properties/42'],
    'rejected' => [PropertyRejectedNotification::class, 'property.rejected', '/my-properties/42/edit'],
    'changes requested' => [PropertyChangesRequestedNotification::class, 'property.changes_requested', '/my-properties/42/edit'],
    'expired' => [PropertyExpiredNotification::class, 'property.expired', '/my-properties?status=expired'],
]);
