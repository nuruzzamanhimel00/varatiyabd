<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Services\Seo\Sitemap;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * `GET /sitemap.xml`: the sitemap, or the index of `sitemap-N.xml` parts when it is large.
     */
    public function index(Sitemap $sitemap): Response
    {
        return $this->xml($sitemap->root());
    }

    /**
     * `GET /sitemap-{part}.xml`.
     */
    public function part(Sitemap $sitemap, string $part): Response
    {
        abort_unless(ctype_digit($part) && strlen($part) <= 6, 404);

        $xml = $sitemap->part((int) $part);

        abort_if($xml === null, 404);

        return $this->xml($xml);
    }

    private function xml(string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=900',
        ]);
    }
}
