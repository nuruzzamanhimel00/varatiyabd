<?php

namespace App\Notifications;

class PropertyChangesRequestedNotification extends PropertyListingNotification
{
    public function type(): string
    {
        return 'property.changes_requested';
    }

    protected function path(): string
    {
        return "/my-properties/{$this->propertyId}/edit";
    }

    protected function mailKey(): string
    {
        return 'changes_requested';
    }
}
