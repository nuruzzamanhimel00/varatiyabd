<?php

namespace App\Console\Commands;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Support\ActivityLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('properties:purge-archived {--days= : Retention in days (default: config varatiya.listing.archive_retention_days)}')]
#[Description('Permanently delete archived, soft-deleted listings (and their photos) past the retention period')]
class PurgeArchivedProperties extends Command
{
    public function handle(): int
    {
        $days = $this->option('days') ?? config('varatiya.listing.archive_retention_days');

        if (! is_numeric($days) || (int) $days < 1) {
            $this->error('The retention period must be at least 1 day.');

            return self::INVALID;
        }

        $cutoff = now()->subDays((int) $days);
        $purged = 0;
        $failed = 0;

        Property::onlyTrashed()
            ->where('status', PropertyStatus::Archived->value)
            ->where('deleted_at', '<=', $cutoff)
            ->chunkById(100, function ($properties) use (&$purged, &$failed): void {
                foreach ($properties as $property) {
                    try {
                        $property->forceDelete();
                        ActivityLogger::log(null, 'property.purged', null, ['property_id' => $property->id]);
                        $purged++;
                    } catch (Throwable $exception) {
                        $failed++;
                        report($exception);
                        Log::error('properties:purge-archived failed for a listing.', [
                            'property_id' => $property->id,
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Purged {$purged} archived listing(s).");

        if ($failed > 0) {
            $this->error("{$failed} listing(s) could not be purged; see the log.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
