<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\AnalyticsRangeRequest;
use App\Services\AdminAnalytics;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin analytics (SRS 23): aggregate platform numbers for a date range.
 * Route-level `role:admin` guards it. The figures are deferred so the page
 * shell and range selector paint first.
 */
class AnalyticsController extends Controller
{
    public function index(AnalyticsRangeRequest $request): Response
    {
        $range = $request->range();

        return Inertia::render('admin/analytics/index', [
            'range' => $range,
            'ranges' => AdminAnalytics::RANGES,
            'analytics' => Inertia::defer(fn (): array => AdminAnalytics::summary($range)),
        ]);
    }
}
