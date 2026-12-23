<?php

namespace App\Http\Controllers\Visits;

use App\Enums\VisitParty;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Engagement\Concerns\PresentsProperties;
use App\Http\Requests\Visits\IndexVisitRequestsRequest;
use App\Http\Requests\Visits\RejectVisitRequestRequest;
use App\Http\Requests\Visits\RescheduleVisitRequestRequest;
use App\Http\Requests\Visits\StoreVisitRequestRequest;
use App\Http\Resources\Public\Localized;
use App\Models\Property;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\ContactReveal;
use App\Services\VisitWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Property visit requests (SRS 12): coordination between a buyer and the
 * listing owner. Nothing here books, charges or agrees anything.
 */
class VisitRequestController extends Controller
{
    use PresentsProperties;

    private const PER_PAGE = 10;

    /**
     * Ask the owner of a public listing for a visit.
     */
    public function store(StoreVisitRequestRequest $request, Property $property, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('create', [VisitRequest::class, $property]);

        $visit = $workflow->request($user, $property, $request->visitData());

        if ($request->expectsJson()) {
            return response()->json([
                'visit_request_id' => $visit->getKey(),
                'status' => $visit->status->value,
                'message' => __('visits.flash.requested'),
            ], 201);
        }

        return back()->with('success', __('visits.flash.requested'));
    }

    public function index(IndexVisitRequestsRequest $request, ContactReveal $contacts, VisitWorkflow $workflow): Response
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->tab();
        $status = $request->statusFilter();

        $paginator = VisitRequest::query()
            ->where($tab === 'received' ? 'seller_id' : 'buyer_id', $user->getKey())
            ->with([
                'property' => fn ($query) => $query->withTrashed()->with(['coverImage', 'owner']),
                'buyer:id,name',
                'seller:id,name',
            ])
            ->when($status, fn (Builder $query, VisitStatus $status) => $query->where('status', $status->value))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $visibleIds = $this->publiclyVisibleIds(
            $paginator->getCollection()->pluck('property_id')->map(fn (mixed $id): int => (int) $id)->all(),
        );

        $paginator->through(fn (VisitRequest $visit): array => $this->present($visit, $user, $tab, $visibleIds, $contacts, $workflow));

        return Inertia::render('dashboard/visits/index', [
            'tab' => $tab,
            'status' => $status?->value,
            'statuses' => array_map(fn (VisitStatus $case): string => $case->value, VisitStatus::cases()),
            'counts' => [
                'received' => VisitRequest::query()->where('seller_id', $user->getKey())->count(),
                'received_pending' => VisitRequest::query()
                    ->where('seller_id', $user->getKey())
                    ->where('status', VisitStatus::Pending->value)
                    ->count(),
                'sent' => VisitRequest::query()->where('buyer_id', $user->getKey())->count(),
            ],
            'visits' => $paginator,
            'window' => [
                'min_date' => VisitWorkflow::today()->toDateString(),
                'max_date' => VisitWorkflow::today()->addDays(VisitWorkflow::WINDOW_DAYS)->toDateString(),
                'earliest_time' => VisitWorkflow::EARLIEST_TIME,
                'latest_time' => VisitWorkflow::LATEST_TIME,
            ],
        ]);
    }

    public function accept(Request $request, VisitRequest $visitRequest, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        return $this->act($request, $visitRequest, VisitStatus::Accepted, 'accepted', fn (User $user) => $workflow->accept($visitRequest, $user));
    }

    public function reject(RejectVisitRequestRequest $request, VisitRequest $visitRequest, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        return $this->act($request, $visitRequest, VisitStatus::Rejected, 'rejected', fn (User $user) => $workflow->reject($visitRequest, $user, $request->note()));
    }

    public function reschedule(RescheduleVisitRequestRequest $request, VisitRequest $visitRequest, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        return $this->act($request, $visitRequest, VisitStatus::Rescheduled, 'rescheduled', fn (User $user) => $workflow->reschedule(
            $visitRequest,
            $user,
            $request->suggestedDate(),
            $request->suggestedTime(),
            $request->note(),
        ));
    }

    public function complete(Request $request, VisitRequest $visitRequest, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        return $this->act($request, $visitRequest, VisitStatus::Completed, 'completed', fn (User $user) => $workflow->complete($visitRequest, $user));
    }

    public function cancel(Request $request, VisitRequest $visitRequest, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        return $this->act($request, $visitRequest, VisitStatus::Cancelled, 'cancelled', fn (User $user) => $workflow->cancel($visitRequest, $user));
    }

    public function acceptReschedule(Request $request, VisitRequest $visitRequest, VisitWorkflow $workflow): JsonResponse|RedirectResponse
    {
        return $this->act($request, $visitRequest, VisitStatus::Accepted, 'reschedule_accepted', fn (User $user) => $workflow->acceptReschedule($visitRequest, $user));
    }

    /**
     * Authorise a move to `$to`, run it and answer in the shape the caller wants.
     *
     * @param  callable(User): VisitRequest  $run
     */
    private function act(Request $request, VisitRequest $visit, VisitStatus $to, string $flash, callable $run): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('transition', [$visit, $to]);

        $moved = $run($user);

        if ($request->expectsJson()) {
            return response()->json(['status' => $moved->status->value]);
        }

        return back()->with('success', __('visits.flash.'.$flash));
    }

    /**
     * What one row of the page shows. The other person's phone number is only
     * included once the owner has accepted the visit; email never is.
     *
     * @param  array<int, int>  $visibleIds
     * @return array<string, mixed>
     */
    private function present(VisitRequest $visit, User $viewer, string $tab, array $visibleIds, ContactReveal $contacts, VisitWorkflow $workflow): array
    {
        $property = $visit->property;
        $received = $tab === 'received';
        $party = $received ? VisitParty::Seller : VisitParty::Buyer;
        $accepted = $visit->status === VisitStatus::Accepted;
        $counterpart = $received ? $visit->buyer : $visit->seller;
        $phone = $accepted
            ? ($received ? $visit->buyer_phone : $contacts->phoneNumber($property))
            : null;

        return [
            'id' => $visit->getKey(),
            'status' => $visit->status->value,
            'preferred_date' => $visit->preferred_date->toDateString(),
            'preferred_time' => $visit->preferred_time,
            'suggested_date' => $visit->suggested_date?->toDateString(),
            'suggested_time' => $visit->suggested_time,
            'message' => $visit->message,
            'seller_note' => $visit->seller_note,
            'created_at' => $visit->created_at?->toIso8601String(),
            'responded_at' => $visit->responded_at?->toIso8601String(),
            'counterpart_name' => $counterpart->name,
            'counterpart_phone' => $phone,
            'shared_phone' => $received && $visit->buyer_phone !== null,
            'actions' => $this->actions($visit, $party, $workflow),
            'property' => [
                'id' => $property->getKey(),
                'title' => $property->title,
                'slug' => in_array($visit->property_id, $visibleIds, true) ? $property->slug : null,
                'thumb_url' => Localized::fileUrl($property->coverImage?->thumb_path),
                'available' => in_array($visit->property_id, $visibleIds, true),
            ],
        ];
    }

    /**
     * Which buttons the viewer gets, from the same table the policy uses.
     *
     * @return array<string, bool>
     */
    private function actions(VisitRequest $visit, VisitParty $party, VisitWorkflow $workflow): array
    {
        $can = fn (VisitStatus $to): bool => $visit->status->canTransition($party, $to);

        return [
            'accept' => $party === VisitParty::Seller && $can(VisitStatus::Accepted),
            'reject' => $party === VisitParty::Seller && $can(VisitStatus::Rejected),
            'reschedule' => $party === VisitParty::Seller && $can(VisitStatus::Rescheduled),
            'complete' => $party === VisitParty::Seller && $can(VisitStatus::Completed) && $workflow->dateReached($visit),
            'cancel' => $party === VisitParty::Buyer && $can(VisitStatus::Cancelled),
            'accept_reschedule' => $party === VisitParty::Buyer && $can(VisitStatus::Accepted),
        ];
    }
}
