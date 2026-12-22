<?php

namespace App\Notifications;

class PropertyApprovedNotification extends PropertyListingNotification
{
    public function type(): string
    {
        return 'property.approved';
    }

    protected function path(): string
    {
        return "/properties/{$this->propertyId}";
    }

    protected function mailKey(): string
    {
        return 'approved';
    }
}
