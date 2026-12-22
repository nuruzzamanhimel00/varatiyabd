<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Engagement\ReviewReportRequest;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\User;
use App\Notifications\ReportDismissed;
use App\Notifications\ReportResolved;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Moderation queue for listing reports (SRS 13.5). Reports never hide a
 * listing automatically; an admin reviews and records the outcome.
 */
class ReportController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', PropertyReport::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(ReportStatus::cases(), 'value'))],
            'reason' => ['nullable', 'in:'.implode(',', array_column(ReportReason::cases(), 'value'))],
        ]);

        $status = $validated['status'] ?? ReportStatus::Open->value;
        $reason = $validated['reason'] ?? null;

        $paginator = PropertyReport::query()
            ->with([
                'property' => fn ($query) => $query->withTrashed(),
                'reporter:id,name',
            ])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($reason !== null, fn ($query) => $query->where('reason', $reason))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (PropertyReport $report): array => [
            'id' => $report->getKey(),
            'status' => $report->status->value,
            'reason' => $report->reason->value,
            'details' => $report->details === null ? null : str($report->details)->limit(140)->toString(),
            'created_at' => $report->created_at?->toIso8601String(),
            'property' => [
                'id' => $report->property->getKey(),
                'title' => $report->property->title,
                'status' => $report->property->status->value,
            ],
            'reporter_name' => $report->reporter->name,
        ]);

        $counts = PropertyReport::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/reports/index', [
            'reports' => $paginator,
            'filters' => ['status' => $status, 'reason' => $reason],
            'counts' => collect(ReportStatus::cases())
                ->mapWithKeys(fn (ReportStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'reasons' => array_column(ReportReason::cases(), 'value'),
            'statuses' => array_column(ReportStatus::cases(), 'value'),
        ]);
    }

    public function show(PropertyReport $report): Response
    {
        Gate::authorize('view', $report);

        $report->load([
            'property' => fn ($query) => $query->withTrashed()->with('owner:id,name'),
            'reporter:id,name',
            'handler:id,name',
        ]);

        $property = $report->property;

        $others = PropertyReport::query()
            ->where('property_id', $property->getKey())
            ->whereKeyNot($report->getKey())
            ->whereIn('status', [ReportStatus::Open->value, ReportStatus::Reviewing->value])
            ->with('reporter:id,name')
            ->latest()
            ->get()
            ->map(fn (PropertyReport $other): array => [
                'id' => $other->getKey(),
                'reason' => $other->reason->value,
                'status' => $other->status->value,
                'reporter_name' => $other->reporter->name,
                'created_at' => $other->created_at?->toIso8601String(),
            ])
            ->all();

        $isPublic = Property::query()->publiclyVisible()->whereKey($property->getKey())->exists();

        return Inertia::render('admin/reports/show', [
            'report' => [
                'id' => $report->getKey(),
                'status' => $report->status->value,
                'reason' => $report->reason->value,
                'details' => $report->details,
                'created_at' => $report->created_at?->toIso8601String(),
                'resolved_at' => $report->resolved_at?->toIso8601String(),
                'resolution_note' => $report->resolution_note,
                'handled_by' => $report->handler?->name,
                'reporter_name' => $report->reporter->name,
                'is_closed' => $report->status->isClosed(),
            ],
            'property' => [
                'id' => $property->getKey(),
                'title' => $property->title,
                'slug' => $isPublic ? $property->slug : null,
                'status' => $property->status->value,
                'is_public' => $isPublic,
                'is_deleted' => $property->trashed(),
                'owner_name' => $property->owner->name,
                'owner_id' => $property->user_id,
            ],
            'other_reports' => $others,
        ]);
    }

    public function resolve(ReviewReportRequest $request, PropertyReport $report): RedirectResponse
    {
        return $this->close($request, $report, ReportStatus::Resolved);
    }

    public function dismiss(ReviewReportRequest $request, PropertyReport $report): RedirectResponse
    {
        return $this->close($request, $report, ReportStatus::Dismissed);
    }

    private function close(ReviewReportRequest $request, PropertyReport $report, ReportStatus $outcome): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        Gate::authorize('review', $report);

        if ($report->status->isClosed()) {
            return back()->with('error', __('engagement.report.already_closed'));
        }

        $report->forceFill([
            'status' => $outcome,
            'handled_by' => $admin->getKey(),
            'resolved_at' => now(),
            'resolution_note' => $request->note(),
        ])->save();

        $resolved = $outcome === ReportStatus::Resolved;

        ActivityLogger::log($admin, $resolved ? 'report.resolved' : 'report.dismissed', $report, [
            'property_id' => $report->property_id,
            'note' => $report->resolution_note,
        ]);

        $title = Property::query()->withTrashed()->whereKey($report->property_id)->value('title');

        $report->reporter->notify($resolved
            ? new ReportResolved((string) $title)
            : new ReportDismissed((string) $title));

        return back()->with('success', __($resolved ? 'engagement.report.resolved' : 'engagement.report.dismissed'));
    }
}
