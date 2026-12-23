<?php

namespace App\Http\Controllers\Reviews;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureReviewsEnabled;
use App\Http\Requests\Reviews\ReportReviewRequest;
use App\Http\Requests\Reviews\StoreReviewRequest;
use App\Models\Review;
use App\Models\User;
use App\Services\Reviews\ReviewEligibility;
use App\Services\Reviews\Reviews;
use App\Services\Reviews\ReviewSubmitter;
use App\Services\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Public review actions (SRS 16). Every route sits behind
 * {@see EnsureReviewsEnabled}, so while the module is
 * off none of them exists.
 */
class ReviewController extends Controller
{
    /**
     * Review a seller. The qualifying interaction is found on the server;
     * the browser never names it.
     */
    public function store(StoreReviewRequest $request, string $seller, SellerProfile $profiles, ReviewEligibility $eligibility, ReviewSubmitter $submitter, Reviews $reviews): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $sellerUser = ctype_digit($seller) ? $profiles->findPublic((int) $seller) : null;
        abort_if($sellerUser === null, 404);

        Gate::authorize('create', [Review::class, $sellerUser]);

        $interaction = $eligibility->check($user, $sellerUser)->interaction;
        abort_if($interaction === null, 403);

        $submitter->submit($user, $sellerUser, $interaction, $request->reviewData(), app()->getLocale());

        return back()->with('success', __($reviews->requiresApproval() ? 'reviews.flash.submitted' : 'reviews.flash.published'));
    }

    /**
     * Report a public review for moderators to look at.
     */
    public function report(ReportReviewRequest $request, Review $review, ReviewSubmitter $submitter): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($review->status === ReviewStatus::Approved, 404);

        Gate::authorize('report', $review);

        $submitter->report($user, $review, $request->reason(), $request->note());

        return back()->with('success', __('reviews.flash.reported'));
    }
}
