<?php

namespace App\Console\Commands;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Services\PropertyWorkflow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('properties:expire')]
#[Description('Move approved listings whose expiry date has passed to expired and notify their owners')]
class ExpireProperties extends Command
{
    public function handle(PropertyWorkflow $workflow): int
    {
        $expired = 0;

        Property::query()
            ->where('status', PropertyStatus::Approved->value)
            ->where('expires_at', '<=', now())
            ->with('owner')
            ->chunkById(100, function ($properties) use ($workflow, &$expired): void {
                foreach ($properties as $property) {
                    $workflow->expire($property);
                    $expired++;
                }
            });

        $this->info("Expired {$expired} listing(s).");

        return self::SUCCESS;
    }
}
