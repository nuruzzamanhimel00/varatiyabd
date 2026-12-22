<?php

namespace App\Http\Controllers\Engagement;

use App\Enums\InquiryContactType;
use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Engagement\Concerns\PresentsProperties;
use App\Http\Requests\Engagement\IndexInquiriesRequest;
use App\Http\Requests\Engagement\StoreInquiryRequest;
use App\Http\Requests\Engagement\UpdateInquiryRequest;
use App\Http\Resources\Public\Localized;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\User;
use App\Services\ContactReveal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    use PresentsProperties;

    private const PER_PAGE = 10;

    /**
     * Contact an owner. Call/WhatsApp return the number to the requester only
     * and therefore need a JSON client; the message form also works as a
     * plain Inertia visit.
     */
    public function store(StoreInquiryRequest $request, Property $property, ContactReveal $contactReveal): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $type = $request->contactType();

        Gate::authorize('create', [Inquiry::class, $property]);

        if ($type !== InquiryContactType::Form && ! $request->expectsJson()) {
            abort(406);
        }

        $result = $contactReveal->request($user, $property, $type, $request->validated('message'));

        if (! $request->expectsJson()) {
            return back()->with('success', __('engagement.contact.sent'));
        }

        $payload = [
            'inquiry_id' => $result['inquiry']->getKey(),
            'contact_type' => $type->value,
            'created' => $result['created'],
        ];

        if ($type !== InquiryContactType::Form) {
            $payload['number'] = $result['number'];
            $payload['whatsapp_url'] = $result['whatsapp_url'];
        } else {
            $payload['message'] = __('engagement.contact.sent');
        }

        return response()->json($payload, $result['created'] ? 201 : 200);
    }

    public function index(IndexInquiriesRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $tab = $request->tab();
        $status = $request->statusFilter();

        $query = $this->inboxQuery($user, $tab)
            ->with([
                'property' => fn ($query) => $query->withTrashed()->with('coverImage'),
                'buyer:id,name',
                'seller:id,name',
            ])
            ->when($status, fn (Builder $query, InquiryStatus $status) => $query->where('status', $status->value))
            ->latest()
            ->latest('id');

        $paginator = $query->paginate(self::PER_PAGE)->withQueryString();

        if ($tab === 'received' && $request->header('Purpose') !== 'prefetch') {
            $this->markViewed($paginator->getCollection());
        }

        $visibleIds = $this->publiclyVisibleIds(
            $paginator->getCollection()->pluck('property_id')->map(fn (mixed $id): int => (int) $id)->all(),
        );

        $paginator->through(fn (Inquiry $inquiry): array => $this->present($inquiry, $tab, $visibleIds));

        return Inertia::render('dashboard/inquiries/index', [
            'tab' => $tab,
            'status' => $status?->value,
            'statuses' => array_map(fn (InquiryStatus $case): string => $case->value, InquiryStatus::cases()),
            'counts' => [
                'received' => $user->receivedInquiries()->count(),
                'received_new' => $user->receivedInquiries()->where('status', InquiryStatus::New->value)->count(),
                'sent' => $user->sentInquiries()->count(),
            ],
            'inquiries' => $paginator,
        ]);
    }

    public function update(UpdateInquiryRequest $request, Inquiry $inquiry): JsonResponse|RedirectResponse
    {
        $to = $request->status();

        Gate::authorize('view', $inquiry);
        Gate::authorize('updateStatus', [$inquiry, $to]);

        $inquiry->forceFill(['status' => $to]);

        if ($to === InquiryStatus::Contacted && $inquiry->contacted_at === null) {
            $inquiry->forceFill(['contacted_at' => now()]);
        }

        $inquiry->save();

        if ($request->expectsJson()) {
            return response()->json(['status' => $to->value]);
        }

        return back()->with('success', __('engagement.inquiry.status_updated'));
    }

    /**
     * The seller has now seen these new inquiries (their messages are shown in
     * the inbox), so they move from New to Viewed.
     *
     * @param  Collection<int, Inquiry>  $inquiries
     */
    private function markViewed(Collection $inquiries): void
    {
        $unseen = $inquiries->filter(fn (Inquiry $inquiry): bool => $inquiry->status === InquiryStatus::New);

        if ($unseen->isEmpty()) {
            return;
        }

        $viewedAt = now();

        Inquiry::query()
            ->whereKey($unseen->pluck('id')->all())
            ->where('status', InquiryStatus::New->value)
            ->update(['status' => InquiryStatus::Viewed->value, 'viewed_at' => $viewedAt]);

        $unseen->each(fn (Inquiry $inquiry) => $inquiry->forceFill([
            'status' => InquiryStatus::Viewed,
            'viewed_at' => $viewedAt,
        ])->syncOriginal());
    }

    /**
     * @return Builder<Inquiry>
     */
    private function inboxQuery(User $user, string $tab): Builder
    {
        return Inquiry::query()->where(
            $tab === 'received' ? 'seller_id' : 'buyer_id',
            $user->getKey(),
        );
    }

    /**
     * Never includes anyone's phone number or email.
     *
     * @param  array<int, int>  $visibleIds
     * @return array<string, mixed>
     */
    private function present(Inquiry $inquiry, string $tab, array $visibleIds): array
    {
        $property = $inquiry->property;
        $available = in_array($inquiry->property_id, $visibleIds, true);
        $counterpart = $tab === 'received' ? $inquiry->buyer : $inquiry->seller;

        return [
            'id' => $inquiry->getKey(),
            'status' => $inquiry->status->value,
            'contact_type' => $inquiry->contact_type->value,
            'message' => $inquiry->message,
            'created_at' => $inquiry->created_at?->toIso8601String(),
            'contacted_at' => $inquiry->contacted_at?->toIso8601String(),
            'viewed_at' => $inquiry->viewed_at?->toIso8601String(),
            'counterpart_name' => $counterpart->name,
            'can_close' => $tab === 'sent' && $inquiry->status->isOpen(),
            'property' => [
                'id' => $property->getKey(),
                'title' => $property->title,
                'slug' => $available ? $property->slug : null,
                'thumb_url' => Localized::fileUrl($property->coverImage?->thumb_path),
                'available' => $available,
            ],
        ];
    }
}
