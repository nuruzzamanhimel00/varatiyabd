<?php

namespace App\Console\Commands;

use App\Enums\UserStatus;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\SavedSearchDigest;
use App\Services\PropertySearch;
use App\Services\Search\PropertyFilters;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('saved-searches:notify')]
#[Description('Send one digest notification for each saved search that has new matching listings')]
class NotifySavedSearches extends Command
{
    private const CHUNK_SIZE = 100;

    public function handle(PropertySearch $search): int
    {
        $runStartedAt = now();
        $notified = 0;
        $failed = 0;

        SavedSearch::query()
            ->where('notify', true)
            ->whereIn('user_id', User::query()->select('id')->where('status', UserStatus::Approved->value))
            ->with('user')
            ->chunkById(self::CHUNK_SIZE, function ($savedSearches) use ($search, $runStartedAt, &$notified, &$failed): void {
                foreach ($savedSearches as $savedSearch) {
                    try {
                        if ($this->process($search, $savedSearch, $runStartedAt)) {
                            $notified++;
                        }
                    } catch (Throwable $exception) {
                        $failed++;
                        report($exception);
                        Log::error('saved-searches:notify failed for a saved search.', [
                            'saved_search_id' => $savedSearch->getKey(),
                            'error' => $exception->getMessage(),
                        ]);
                    }
                }
            });

        $this->info("Sent {$notified} saved search digest(s).");

        if ($failed > 0) {
            $this->error("{$failed} saved search(es) failed; see the log.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Check one saved search. Returns whether a digest was sent.
     *
     * A search notified less than {@see SavedSearch::NOTIFY_INTERVAL_HOURS}
     * hours ago is left untouched (its window is not advanced), so listings that
     * arrive meanwhile are announced together in its next digest.
     */
    private function process(PropertySearch $search, SavedSearch $savedSearch, CarbonInterface $runStartedAt): bool
    {
        $user = $savedSearch->user;

        if (! $user->status->canAccess()) {
            return false;
        }

        $lastNotifiedAt = $savedSearch->last_notified_at;

        if ($lastNotifiedAt !== null && $lastNotifiedAt->greaterThan($runStartedAt->copy()->subHours(SavedSearch::NOTIFY_INTERVAL_HOURS))) {
            return false;
        }

        $since = $savedSearch->last_checked_at ?? $savedSearch->created_at;

        $matches = $search->query(PropertyFilters::fromArray($savedSearch->criteria))
            ->where('properties.published_at', '>=', $since)
            ->where('properties.published_at', '<', $runStartedAt);

        $count = (clone $matches)->count();

        $update = ['last_checked_at' => $runStartedAt];

        if ($count > 0) {
            $newest = $matches
                ->orderByDesc('properties.published_at')
                ->orderByDesc('properties.id')
                ->limit(SavedSearchDigest::TITLE_LIMIT)
                ->get();
            $titles = [];

            foreach ($newest as $property) {
                $titles[] = $property->title;
            }

            $user->notify(new SavedSearchDigest($savedSearch->getKey(), $savedSearch->name, $count, $titles, $savedSearch->path()));

            $update['last_notified_at'] = $runStartedAt;
        }

        $savedSearch->forceFill($update)->save();

        return $count > 0;
    }
}
