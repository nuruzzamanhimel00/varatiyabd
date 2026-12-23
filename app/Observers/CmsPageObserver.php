<?php

namespace App\Observers;

use App\Models\CmsPage;
use App\Services\Cms\CmsPages;
use App\Services\Seo\Sitemap;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * Drops the cached footer links and sitemap whenever a page changes (created,
 * edited, published, unpublished, deleted), after the surrounding transaction
 * commits so a concurrent request cannot re-cache the old state.
 */
class CmsPageObserver implements ShouldHandleEventsAfterCommit
{
    public function saved(CmsPage $page): void
    {
        $this->invalidate();
    }

    public function deleted(CmsPage $page): void
    {
        $this->invalidate();
    }

    private function invalidate(): void
    {
        CmsPages::forget();
        Sitemap::flush();
    }
}
