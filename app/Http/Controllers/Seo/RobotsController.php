<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Services\Seo\RobotsTxt;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /**
     * `GET /robots.txt`: public site allowed in production, everything blocked elsewhere.
     */
    public function __invoke(RobotsTxt $robots): Response
    {
        return response($robots->render(app()->environment('production')), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
