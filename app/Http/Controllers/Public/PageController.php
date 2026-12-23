<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Cms\CmsPageRenderer;
use App\Services\Cms\CmsPages;
use App\Services\Seo\StaticPages;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The static information pages (about, contact, help, faq, how-it-works,
 * safety, terms, privacy). Text lives in `lang/{bn,en}/pages.php` and can be
 * overridden per language from the admin panel (see {@see CmsPages});
 * each page is indexable with its own title and description, and the legal
 * pages carry a "draft - legal review pending" notice until an admin clears it.
 */
class PageController extends Controller
{
    /**
     * `GET /{slug}` for every slug in {@see StaticPages}; the slug arrives as a route default.
     */
    public function show(Request $request, CmsPages $pages, CmsPageRenderer $renderer): Response
    {
        $slug = (string) $request->route('page');

        abort_unless(StaticPages::exists($slug), 404);

        return $renderer->render(
            $slug,
            $pages->staticContent($slug, $pages->liveOverride($slug)),
            StaticPages::all()[$slug],
        );
    }
}
