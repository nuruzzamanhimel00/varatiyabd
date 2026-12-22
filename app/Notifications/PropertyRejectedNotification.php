<?php

namespace App\Notifications;

class PropertyRejectedNotification extends PropertyListingNotification
{
    public function type(): string
    {
        return 'property.rejected';
    }

    protected function path(): string
    {
        return "/my-properties/{$this->propertyId}/edit";
    }

    protected function mailKey(): string
    {
        return 'rejected';
    }
}
