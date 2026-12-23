<?php

namespace App\Http\Controllers\Seller;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reviews\ReplyReviewRequest;
use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewPresenter;
use App\Services\Reviews\ReviewStats;
use App\Services\Reviews\ReviewSubmitter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The seller's view of reviews about them, with the single reply (SRS 16).
 */
class ReviewController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request, ReviewStats $stats): Response
    {
        /** @var User $user */
        $user = $request->user();

        $paginator = Review::query()
            ->where('seller_id', $user->getKey())
            ->whereIn('status', [ReviewStatus::Approved->value, ReviewStatus::Hidden->value])
            ->with('reviewer:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (Review $review): array => [
            ...ReviewPresenter::publicReview($review, $user),
            'status' => $review->status->value,
            'can_reply' => Gate::forUser($user)->allows('reply', $review),
        ]);

        return Inertia::render('dashboard/reviews/index', [
            'reviews' => $paginator,
            'summary' => $stats->forSeller((int) $user->getKey()),
            'reply_max' => Review::REPLY_MAX,
        ]);
    }

    public function reply(ReplyReviewRequest $request, Review $review, ReviewSubmitter $submitter): RedirectResponse
    {
        Gate::authorize('reply', $review);

        $submitter->reply($review, (string) $request->validated('body'));

        return back()->with('success', __('reviews.flash.replied'));
    }
}
