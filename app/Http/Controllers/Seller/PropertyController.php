<?php

namespace App\Http\Controllers\Seller;

use App\Enums\Furnishing;
use App\Enums\PropertyStatus;
use App\Enums\TenantType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Property\PropertyFormRequest;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\SubmitPropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Models\Area;
use App\Models\District;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\Upazila;
use App\Models\User;
use App\Services\PropertyImageService;
use App\Services\PropertyWorkflow;
use App\Services\ReferenceData;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    private const ABILITIES = ['update', 'submit', 'renew', 'markRented', 'markUnavailable', 'reactivate', 'delete'];

    public function __construct(
        private readonly PropertyWorkflow $workflow,
        private readonly PropertyImageService $images,
        private readonly ReferenceData $reference,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Property::class);

        /** @var User $user */
        $user = $request->user();
        $statuses = array_map(fn (PropertyStatus $status): string => $status->value, array_filter(
            PropertyStatus::cases(),
            fn (PropertyStatus $status): bool => $status !== PropertyStatus::Archived,
        ));

        $filter = $request->validate([
            'status' => ['nullable', 'string', Rule::in($statuses)],
        ])['status'] ?? null;

        $counts = $user->properties()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total);

        $properties = $user->properties()
            ->with(['category:id,name_bn,name_en', 'area:id,name_bn,name_en', 'upazila:id,name_bn,name_en', 'district:id,name_bn,name_en', 'coverImage'])
            ->when($filter !== null, fn ($query) => $query->where('status', $filter))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Property $property): array => $this->row($property, $user));

        return Inertia::render('dashboard/properties/index', [
            'properties' => $properties,
            'filter' => $filter,
            'statuses' => $statuses,
            'counts' => (object) $counts->all(),
            'total' => $counts->sum(),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Property::class);

        return Inertia::render('dashboard/properties/create', $this->formProps(null, $request->user()));
    }

    public function store(StorePropertyRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $property = $this->workflow->create($user, $request->propertyData(), $request->attributeValues());

        return redirect(Locale::route('seller.properties.edit', ['property' => $property->id], false).'?step=photos')
            ->with('success', __('properties.flash.draft_created'));
    }

    public function edit(Request $request, Property $property): Response
    {
        Gate::authorize('update', $property);

        return Inertia::render('dashboard/properties/edit', $this->formProps($property, $request->user()));
    }

    public function update(UpdatePropertyRequest $request, Property $property): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($request->boolean('submit')) {
            Gate::authorize('submit', $property);
        }

        $sentToReview = $this->workflow->applyEdit($property, $request->propertyData(), $request->attributeValues(), $user);

        if ($request->boolean('submit')) {
            $this->workflow->submit($property, $user);

            return $this->toList('success', __('properties.flash.submitted'));
        }

        $back = redirect(Locale::route('seller.properties.edit', ['property' => $property->id], false));

        return $sentToReview
            ? $back->with('info', __('properties.flash.sent_to_review'))
            : $back->with('success', __('properties.flash.saved'));
    }

    public function submit(SubmitPropertyRequest $request, Property $property): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->workflow->submit($property, $user);

        return $this->toList('success', __('properties.flash.submitted'));
    }

    public function markRented(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('markRented', $property);
        $this->workflow->markRented($property, $request->user());

        return $this->toList('success', __('properties.flash.rented'));
    }

    public function markUnavailable(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('markUnavailable', $property);
        $this->workflow->markUnavailable($property, $request->user());

        return $this->toList('success', __('properties.flash.unavailable'));
    }

    public function reactivate(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('reactivate', $property);
        $this->workflow->reactivate($property, $request->user());

        return $this->toList('success', __('properties.flash.reactivated'));
    }

    public function renew(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('renew', $property);
        $wasExpired = $property->status === PropertyStatus::Expired;
        $this->workflow->renew($property, $request->user());

        return $wasExpired
            ? $this->toList('info', __('properties.flash.renewed_for_review'))
            : $this->toList('success', __('properties.flash.renewed'));
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('delete', $property);
        $this->workflow->archive($property, $request->user(), softDelete: true);

        return $this->toList('success', __('properties.flash.archived'));
    }

    private function toList(string $flash, string $message): RedirectResponse
    {
        return redirect(Locale::route('seller.properties.index', [], false))->with($flash, $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Property $property, User $user): array
    {
        $cover = $property->coverImage;

        return [
            'id' => $property->id,
            'title' => $property->title,
            'status' => $property->status->value,
            'monthly_rent' => $property->monthly_rent,
            'category_name' => $this->name($property->category),
            'location_label' => $this->name($property->area ?? $property->upazila ?? $property->district),
            'cover_url' => $cover === null ? null : $this->images->urls($cover)['thumb_url'],
            'expires_at' => $property->expires_at?->toIso8601String(),
            'updated_at' => $property->updated_at?->toIso8601String(),
            'rejection_reason' => $property->status->isEditableByOwner() ? $property->rejection_reason : null,
            'views_count' => $property->views_count,
            'can' => $this->abilities($user, $property),
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function abilities(User $user, Property $property): array
    {
        $gate = Gate::forUser($user);

        return collect(self::ABILITIES)
            ->mapWithKeys(fn (string $ability): array => [$ability => $gate->allows($ability, $property)])
            ->all();
    }

    private function name(PropertyCategory|Area|Upazila|District|null $model): ?string
    {
        if ($model === null) {
            return null;
        }

        return app()->getLocale() === 'en' ? $model->name_en : $model->name_bn;
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?Property $property, ?User $user): array
    {
        $property?->load(['images', 'attributeValues']);

        return [
            'property' => $property === null ? null : $this->formValues($property),
            'status' => $property?->status->value ?? PropertyStatus::Draft->value,
            'rejection_reason' => $property?->status->isEditableByOwner() ? $property->rejection_reason : null,
            'can' => $property === null || $user === null ? (object) [] : $this->abilities($user, $property),
            'categories' => $this->reference->categories(),
            'locations' => [
                'divisions' => $this->reference->divisions(),
                'districts' => $property === null ? [] : $this->reference->districts($property->division_id),
                'cities' => $property === null ? [] : $this->reference->cities($property->district_id),
                'upazilas' => $property === null ? [] : $this->reference->upazilas($property->district_id),
                'areas' => $property?->upazila_id === null ? [] : $this->reference->areas($property->upazila_id),
            ],
            'images' => $property === null ? [] : $property->images->map(fn (PropertyImage $image): array => [
                'id' => $image->id,
                'is_cover' => $image->is_cover,
                'sort_order' => $image->sort_order,
                'width' => $image->width,
                'height' => $image->height,
                ...$this->images->urls($image),
            ])->all(),
            'limits' => $this->images->limits(),
            'options' => [
                'furnishing' => array_map(fn (Furnishing $case): string => $case->value, Furnishing::cases()),
                'tenant_type' => array_map(fn (TenantType $case): string => $case->value, TenantType::cases()),
            ],
            'reapproval_fields' => config('varatiya.listing.reapproval_fields'),
            'bounds' => [
                'lat' => [PropertyFormRequest::LAT_MIN, PropertyFormRequest::LAT_MAX],
                'lng' => [PropertyFormRequest::LNG_MIN, PropertyFormRequest::LNG_MAX],
            ],
            'default_phone' => $property === null ? $user?->phone : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formValues(Property $property): array
    {
        return [
            'id' => $property->id,
            'title' => $property->title,
            'description' => $property->description,
            'category_id' => $property->category_id,
            'subcategory_id' => $property->subcategory_id,
            'size_sqft' => $property->size_sqft,
            'monthly_rent' => $property->monthly_rent,
            'advance_rent' => $property->advance_rent,
            'security_deposit' => $property->security_deposit,
            'service_charge' => $property->service_charge,
            'utility_bill' => $property->utility_bill,
            'other_charges' => $property->other_charges,
            'available_from' => $property->available_from?->toDateString(),
            'division_id' => $property->division_id,
            'district_id' => $property->district_id,
            'city_id' => $property->city_id,
            'upazila_id' => $property->upazila_id,
            'area_id' => $property->area_id,
            'road_address' => $property->road_address,
            'full_address' => $property->full_address,
            'latitude' => $property->latitude,
            'longitude' => $property->longitude,
            'contact_phone' => $property->contact_phone,
            'whatsapp_number' => $property->whatsapp_number,
            'show_phone' => $property->show_phone,
            'bedrooms' => $property->bedrooms,
            'bathrooms' => $property->bathrooms,
            'balcony' => $property->balcony,
            'floor_number' => $property->floor_number,
            'total_floors' => $property->total_floors,
            'furnishing' => $property->furnishing?->value,
            'tenant_type' => $property->tenant_type?->value,
            'has_parking' => $property->has_parking,
            'has_lift' => $property->has_lift,
            'attributes' => $property->attributeValues->mapWithKeys(fn ($value): array => [$value->definition_id => $value->value])->all(),
            'expires_at' => $property->expires_at?->toIso8601String(),
        ];
    }
}
