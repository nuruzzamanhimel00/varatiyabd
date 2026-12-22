<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Property\AddPropertyNoteRequest;
use App\Http\Requests\Property\RejectPropertyRequest;
use App\Http\Requests\Property\RequestPropertyChangesRequest;
use App\Models\Area;
use App\Models\City;
use App\Models\District;
use App\Models\Division;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\PropertyStatusHistory;
use App\Models\PropertySubcategory;
use App\Models\Upazila;
use App\Models\User;
use App\Services\PropertyImageService;
use App\Services\PropertyWorkflow;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PropertyModerationController extends Controller
{
    private const ABILITIES = ['approve', 'reject', 'requestChanges', 'addNote', 'adminArchive'];

    public function __construct(
        private readonly PropertyWorkflow $workflow,
        private readonly PropertyImageService $images,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('moderate', Property::class);

        $statuses = array_map(fn (PropertyStatus $status): string => $status->value, PropertyStatus::cases());

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in([...$statuses, 'all'])],
            'category' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $filters['status'] ?? PropertyStatus::Pending->value;
        $search = trim((string) ($filters['search'] ?? ''));
        $like = '%'.addcslashes($search, '\\%_').'%';

        $query = Property::withTrashed()
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when(isset($filters['category']), fn ($query) => $query->where('category_id', $filters['category']))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($like, $search): void {
                $query->where('title', 'like', $like)
                    ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', $like));

                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            }));

        $counts = Property::withTrashed()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total): int => (int) $total);

        $properties = $query
            ->with(['owner:id,name,status', 'category:id,name_bn,name_en', 'district:id,name_bn,name_en', 'coverImage'])
            ->withCount('images')
            ->oldest('updated_at')
            ->oldest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Property $property): array => [
                'id' => $property->id,
                'title' => $property->title,
                'status' => $property->status->value,
                'monthly_rent' => $property->monthly_rent,
                'category_name' => $this->name($property->category),
                'location_label' => $this->name($property->district),
                'owner_name' => $property->owner->name,
                'owner_status' => $property->owner->status->value,
                'images_count' => $property->images_count,
                'cover_url' => $property->coverImage === null ? null : $this->images->urls($property->coverImage)['thumb_url'],
                'submitted_at' => $property->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/properties/index', [
            'properties' => $properties,
            'filters' => ['status' => $status, 'category' => $filters['category'] ?? null, 'search' => $search],
            'statuses' => $statuses,
            'counts' => (object) $counts->all(),
            'categories' => PropertyCategory::query()->active()->ordered()->get(['id', 'name_bn', 'name_en']),
        ]);
    }

    public function show(Request $request, Property $property): Response
    {
        Gate::authorize('moderate', Property::class);

        $property->load([
            'owner', 'category', 'subcategory', 'division', 'district', 'city', 'upazila', 'area', 'images',
            'attributeValues.definition.subcategories', 'statusHistories.changedBy:id,name',
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $gate = Gate::forUser($admin);
        $owner = $property->owner;

        return Inertia::render('admin/properties/show', [
            'property' => [
                'id' => $property->id,
                'title' => $property->title,
                'description' => $property->description,
                'status' => $property->status->value,
                'is_archived' => $property->trashed(),
                'rejection_reason' => $property->rejection_reason,
                'category_name' => $this->name($property->category),
                'subcategory_name' => $this->name($property->subcategory),
                'monthly_rent' => $property->monthly_rent,
                'advance_rent' => $property->advance_rent,
                'security_deposit' => $property->security_deposit,
                'service_charge' => $property->service_charge,
                'utility_bill' => $property->utility_bill,
                'other_charges' => $property->other_charges,
                'size_sqft' => $property->size_sqft,
                'available_from' => $property->available_from?->toDateString(),
                'bedrooms' => $property->bedrooms,
                'bathrooms' => $property->bathrooms,
                'balcony' => $property->balcony,
                'floor_number' => $property->floor_number,
                'total_floors' => $property->total_floors,
                'furnishing' => $property->furnishing?->value,
                'tenant_type' => $property->tenant_type?->value,
                'has_parking' => $property->has_parking,
                'has_lift' => $property->has_lift,
                'location' => collect([$property->area, $property->upazila, $property->city, $property->district, $property->division])
                    ->filter()->map(fn ($place): ?string => $this->name($place))->values()->all(),
                'road_address' => $property->road_address,
                'full_address' => $property->full_address,
                'latitude' => $property->latitude,
                'longitude' => $property->longitude,
                'contact_phone' => $property->contact_phone,
                'whatsapp_number' => $property->whatsapp_number,
                'show_phone' => $property->show_phone,
                'created_at' => $property->created_at?->toIso8601String(),
                'published_at' => $property->published_at?->toIso8601String(),
                'expires_at' => $property->expires_at?->toIso8601String(),
                'attributes' => $property->attributeValues
                    ->filter(fn (PropertyAttribute $value): bool => $value->definition->appliesToSubcategory($property->subcategory_id))
                    ->values()
                    ->map(fn (PropertyAttribute $value): array => [
                        'label_bn' => $value->definition->label_bn,
                        'label_en' => $value->definition->label_en,
                        'type' => $value->definition->type,
                        'value' => $value->value,
                        'options' => $value->definition->options,
                    ])->all(),
                'images' => $property->images->map(fn (PropertyImage $image): array => [
                    'id' => $image->id,
                    'is_cover' => $image->is_cover,
                    ...$this->images->urls($image),
                ])->all(),
            ],
            'owner' => [
                'id' => $owner->id,
                'name' => $owner->name,
                'status' => $owner->status->value,
                'is_verified' => $owner->isAdminVerified(),
                'joined_at' => $owner->created_at?->toIso8601String(),
                'listings_count' => $owner->properties()->count(),
                'is_self' => $owner->id === $admin->id,
            ],
            'history' => $property->statusHistories->sortByDesc('id')->values()->map(fn (PropertyStatusHistory $entry): array => [
                'id' => $entry->id,
                'from_status' => $entry->from_status?->value,
                'to_status' => $entry->to_status->value,
                'note' => $entry->note,
                'is_internal' => $entry->is_internal,
                'changed_by' => $entry->changedBy?->name,
                'created_at' => $entry->created_at?->toIso8601String(),
            ])->all(),
            'can' => collect(self::ABILITIES)
                ->mapWithKeys(fn (string $ability): array => [$ability => $gate->allows($ability, $property)])
                ->all(),
            'blockers' => (object) $this->workflow->approvalBlockers($property),
        ]);
    }

    public function approve(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('approve', $property);
        $this->workflow->approve($property, $request->user());

        return $this->back($property, __('properties.flash.approved'));
    }

    public function reject(RejectPropertyRequest $request, Property $property): RedirectResponse
    {
        $this->workflow->reject($property, $request->user(), $request->string('reason')->toString());

        return $this->back($property, __('properties.flash.rejected'));
    }

    public function requestChanges(RequestPropertyChangesRequest $request, Property $property): RedirectResponse
    {
        $this->workflow->requestChanges($property, $request->user(), $request->string('message')->toString());

        return $this->back($property, __('properties.flash.changes_requested'));
    }

    public function note(AddPropertyNoteRequest $request, Property $property): RedirectResponse
    {
        $this->workflow->addNote($property, $request->user(), $request->string('note')->toString());

        return $this->back($property, __('properties.flash.note_added'));
    }

    public function archive(Request $request, Property $property): RedirectResponse
    {
        Gate::authorize('adminArchive', $property);
        $this->workflow->archive($property, $request->user());

        return $this->back($property, __('properties.flash.archived'));
    }

    private function back(Property $property, string $message): RedirectResponse
    {
        return redirect(Locale::route('admin.properties.show', ['property' => $property->id], false))->with('success', $message);
    }

    private function name(PropertyCategory|PropertySubcategory|Division|District|City|Upazila|Area|null $model): ?string
    {
        if ($model === null) {
            return null;
        }

        return app()->getLocale() === 'en' ? $model->name_en : $model->name_bn;
    }
}
