<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewReportStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ModerationNoteRequest;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\User;
use App\Services\Reviews\ReviewModeration;
use App\Services\Reviews\Reviews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Review moderation queue (SRS 16, 23). Reachable while the module is off so
 * admins can prepare; the page says so.
 */
class ReviewController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request, Reviews $reviews): Response
    {
        Gate::authorize('viewAny', Review::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', array_column(ReviewStatus::cases(), 'value'))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? ReviewStatus::Pending->value;
        $search = trim((string) ($validated['q'] ?? ''));

        $paginator = Review::query()
            ->with(['reviewer:id,name', 'seller:id,name', 'moderator:id,name'])
            ->withCount(['reports as open_reports_count' => fn (Builder $query) => $query->where('status', ReviewReportStatus::Open->value)])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.$search.'%';

                $query->where(function (Builder $inner) use ($like): void {
                    $inner->where('body', 'like', $like)
                        ->orWhere('title', 'like', $like)
                        ->orWhereHas('reviewer', fn (Builder $user) => $user->where('name', 'like', $like))
                        ->orWhereHas('seller', fn (Builder $user) => $user->where('name', 'like', $like));
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (Review $review): array => [
            'id' => $review->getKey(),
            'status' => $review->status->value,
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'reviewer_name' => $review->reviewer->name,
            'seller_name' => $review->seller->name,
            'seller_id' => $review->seller_id,
            'created_at' => $review->created_at?->toIso8601String(),
            'moderated_by' => $review->moderator?->name,
            'moderation_note' => $review->moderation_note,
            'open_reports' => (int) $review->getAttribute('open_reports_count'),
            'transitions' => array_map(fn (ReviewStatus $to): string => $to->value, $review->status->transitions()),
        ]);

        $counts = Review::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('admin/reviews/index', [
            'reviews' => $paginator,
            'filters' => ['status' => $status, 'q' => $search === '' ? null : $search],
            'counts' => collect(ReviewStatus::cases())
                ->mapWithKeys(fn (ReviewStatus $case): array => [$case->value => (int) ($counts[$case->value] ?? 0)])
                ->all(),
            'statuses' => array_column(ReviewStatus::cases(), 'value'),
            'open_reports' => ReviewReport::query()->where('status', ReviewReportStatus::Open->value)->count(),
            'module_enabled' => $reviews->enabled(),
        ]);
    }

    public function approve(Request $request, Review $review, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('moderate', $review);

        $moderation->approve($review, $this->admin($request));

        return back()->with('success', __('reviews.moderation.approved'));
    }

    public function reject(ModerationNoteRequest $request, Review $review, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('moderate', $review);

        $moderation->reject($review, $this->admin($request), (string) $request->note());

        return back()->with('success', __('reviews.moderation.rejected'));
    }

    public function hide(ModerationNoteRequest $request, Review $review, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('moderate', $review);

        $moderation->hide($review, $this->admin($request), $request->note());

        return back()->with('success', __('reviews.moderation.hidden'));
    }

    public function restore(Request $request, Review $review, ReviewModeration $moderation): RedirectResponse
    {
        Gate::authorize('moderate', $review);

        $moderation->restore($review, $this->admin($request));

        return back()->with('success', __('reviews.moderation.restored'));
    }

    private function admin(Request $request): User
    {
        /** @var User $admin */
        $admin = $request->user();

        return $admin;
    }
}
