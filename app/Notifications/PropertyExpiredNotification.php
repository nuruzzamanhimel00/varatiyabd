<?php

namespace App\Notifications;

class PropertyExpiredNotification extends PropertyListingNotification
{
    public function type(): string
    {
        return 'property.expired';
    }

    protected function path(): string
    {
        return '/my-properties?status=expired';
    }

    protected function mailKey(): string
    {
        return 'expired';
    }
}
