<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\AdminStats;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin overview: moderation queues, platform counts and the audit feed.
 * Route-level `role:admin` guards it; the activity feed is deferred so the
 * counts paint first.
 */
class DashboardController extends Controller
{
    public const ACTIVITY_LIMIT = 15;

    public function __invoke(): Response
    {
        return Inertia::render('admin/dashboard', [
            'stats' => AdminStats::summary(),
            'activity' => Inertia::defer(fn (): array => $this->activity()),
        ]);
    }

    /**
     * Latest audit entries. Never exposes IP, user agent or raw properties.
     *
     * @return list<array{id: int, action: string, actor_name: string|null, subject_type: string|null, subject_id: int|null, created_at: string|null}>
     */
    private function activity(): array
    {
        $entries = ActivityLog::query()
            ->with('user:id,name')
            ->latest('id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->user?->name,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return array_values($entries);
    }
}
