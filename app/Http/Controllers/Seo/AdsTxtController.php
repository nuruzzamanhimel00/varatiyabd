<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Services\Ads;
use Illuminate\Http\Response;

class AdsTxtController extends Controller
{
    /**
     * `GET /ads.txt`: the authorised-seller line for the configured AdSense publisher,
     * or a 404 while ads are off or no publisher id is set.
     */
    public function __invoke(Ads $ads): Response
    {
        $line = $ads->adsTxtLine();

        abort_if($line === null, 404);

        return response($line."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
