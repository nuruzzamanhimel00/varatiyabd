<?php

namespace App\Console\Commands;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Services\PropertyWorkflow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('properties:expire')]
#[Description('Move approved listings whose expiry date has passed to expired and notify their owners')]
class ExpireProperties extends Command
{
    public function handle(PropertyWorkflow $workflow): int
    {
        $expired = 0;
        $failed = 0;

        Property::query()
            ->where('status', PropertyStatus::Approved->value)
            ->where('expires_at', '<=', now())
            ->with('owner')
            ->chunkById(100, function ($properties) use ($workflow, &$expired, &$failed): void {
                foreach ($properties as $property) {
                    try {
                        $workflow->expire($property);
                        $expired++;
                    } catch (Throwable $exception) {
                        $failed++;
                        report($exception);
                        Log::error('properties:expire failed for a listing.', [
                            'property_id' => $property->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Expired {$expired} listing(s).");

        if ($failed > 0) {
            $this->error("{$failed} listing(s) could not be expired; see the log.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
