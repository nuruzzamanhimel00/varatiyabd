<?php

namespace App\Console\Commands;

use Illuminate\Cache\DatabaseStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Laravel only removes an expired row from the database cache when somebody asks for that key again.
 * Routes, address searches and rate limits use keys that rarely come back, so they would pile up.
 */
#[Signature('cache:prune-expired')]
#[Description('Delete expired rows of the database cache (other cache stores clean up themselves)')]
class PruneExpiredCache extends Command
{
    private const CHUNK = 1000;

    public function handle(): int
    {
        if (! Cache::getStore() instanceof DatabaseStore) {
            $this->info('The cache is not kept in the database: nothing to do.');

            return self::SUCCESS;
        }

        $store = config('cache.stores.'.Cache::getDefaultDriver());
        $connection = DB::connection($store['connection'] ?? null);
        $table = (string) ($store['table'] ?? 'cache');
        $now = now()->getTimestamp();
        $deleted = 0;

        // Small steps, so visitors never wait for a long delete.
        do {
            $keys = $connection->table($table)->where('expiration', '<=', $now)->limit(self::CHUNK)->pluck('key');
            $deleted += $connection->table($table)->whereIn('key', $keys)->where('expiration', '<=', $now)->delete();
        } while ($keys->count() === self::CHUNK);

        $this->info("Deleted {$deleted} expired cache row(s).");

        return self::SUCCESS;
    }
}
