<?php

namespace App\Observers;

use App\Models\User;
use App\Services\Seo\Sitemap;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Only listings of approved owners are public, so an owner being approved,
 * suspended or rejected changes the sitemap too; so does a rename, because
 * the seller profile URL carries a slug of the name.
 */
class UserSitemapObserver implements ShouldHandleEventsAfterCommit
{
    public function updated(User $user): void
    {
        if ($user->wasChanged(['status', 'name'])) {
            Sitemap::flush();
        }
    }

    public function deleted(User $user): void
    {
        Sitemap::flush();
    }
}
