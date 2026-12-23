<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Cms\CmsPageRenderer;
use App\Services\Cms\CmsPages;
use Inertia\Response;

/**
 * Admin-created information pages at /p/{slug}. A draft, a page scheduled for
 * later and an unknown slug all answer 404.
 */
class CustomPageController extends Controller
{
    public function show(string $slug, CmsPages $pages, CmsPageRenderer $renderer): Response
    {
        $page = $pages->liveCustom($slug);

        abort_if($page === null, 404);

        return $renderer->render($page->slug, $pages->customContent($page), 'pages.custom.show', ['slug' => $page->slug]);
    }
}
