<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewReportReason;
use App\Enums\ReviewReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ModerationNoteRequest;
use App\Models\ReviewReport;
use App\Models\User;
use App\Services\Reviews\ReviewModeration;
use App\Services\Reviews\Reviews;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reports against reviews: dismiss, hide the review or warn the reviewer.
 */
class ReviewReportController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request, Reviews $reviews): Response
    {
        Gate::authorize('viewAny', ReviewReport::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(ReviewReportStatus::cases(), 'value'))],
        ]);

        $status = $validated['status'] ?? ReviewReportStatus::Open->value;

        $paginator = ReviewReport::query()
            ->with(['review.reviewer:id,name', 'review.seller:id,name', 'reporter:id,name', 'handler:id,name'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (ReviewReport $report): array => [
            'id' => $report->getKey(),
            'status' => $report->status->value,
            'reason' => $report->reason->value,
            'note' => $report->note,
            'created_at' => $report->created_at?->toIso8601String(),
            'reporter_name' => $report->reporter->name,
            'handled_by' => $report->handler?->name,
            'resolution_note' => $report->resolution_note,
            'is_closed' => $report->status->isClosed(),
            'review' => [
                'id' => $report->review->getKey(),
                'status' => $report->review->status->value,
                'rating' => $report->review->rating,
                'title' => $report->review->title,
                'body' => $report->review->body,
                'reviewer_name' => $report->review->reviewer->name,
                'seller_name' => $report->review->seller->name,
            ],
        ]);

        $counts = ReviewReport::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/reviews/reports', [
            'reports' => $paginator,
            'filters' => ['status' => $status],
            'counts' => collect(ReviewReportStatus::cases())
                ->mapWithKeys(fn (ReviewReportStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'statuses' => array_column(ReviewReportStatus::cases(), 'value'),
            'reasons' => array_column(ReviewReportReason::cases(), 'value'),
            'module_enabled' => $reviews->enabled(),
        ]);
    }

    public function dismiss(ModerationNoteRequest $request, ReviewReport $reviewReport, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('handle', $reviewReport);

        $moderation->dismissReport($reviewReport, $this->admin($request), $request->note());

        return back()->with('success', __('reviews.moderation.report_dismissed'));
    }

    public function hide(ModerationNoteRequest $request, ReviewReport $reviewReport, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('handle', $reviewReport);

        $moderation->hideReported($reviewReport, $this->admin($request), $request->note());

        return back()->with('success', __('reviews.moderation.report_hidden'));
    }

    public function warn(ModerationNoteRequest $request, ReviewReport $reviewReport, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('handle', $reviewReport);

        $moderation->warnReviewer($reviewReport, $this->admin($request), $request->note());

        return back()->with('success', __('reviews.moderation.report_warned'));
    }

    private function admin(Request $request): User
    {
        /** @var User $admin */
        $admin = $request->user();

        return $admin;
    }
}
