<?php

namespace App\Services;

use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Models\PropertyAttribute;
use App\Models\PropertyStatusHistory;
use App\Models\User;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Support\ActivityLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The single place that creates listings and changes their status.
 *
 * Every transition is validated against `PropertyStatus::canTransitionTo()`,
 * written to `property_status_histories` and the activity log, stamps the
 * lifecycle columns and notifies the owner where the product asks for it.
 */
final class PropertyWorkflow
{
    public function __construct(private readonly ReferenceData $reference) {}

    /**
     * Create a draft listing for the owner.
     *
     * @param  array<string, mixed>  $data  validated, fillable listing columns
     * @param  array<int, string|null>  $attributes  category attribute values keyed by definition id
     */
    public function create(User $owner, array $data, array $attributes = []): Property
    {
        return DB::transaction(function () use ($owner, $data, $attributes): Property {
            $property = new Property;
            $property->fill($data);
            $property->user_id = $owner->id;
            $property->slug = $this->makeSlug($property);
            $property->save();

            $this->syncAttributes($property, $attributes);
            $this->recordHistory($property, null, PropertyStatus::Draft, $owner);
            ActivityLogger::log($owner, 'property.created', $property);

            return $property;
        });
    }

    /**
     * Apply an owner edit. Changing a re-approval field of an approved listing
     * sends it back to review; rented/unavailable listings cannot change them.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string|null>  $attributes
     * @return bool whether the listing was sent back to review
     *
     * @throws ValidationException
     */
    public function applyEdit(Property $property, array $data, array $attributes, User $actor): bool
    {
        $property->fill($data);

        /** @var list<string> $reviewFields */
        $reviewFields = config('varatiya.listing.reapproval_fields');
        $keyChanges = array_values(array_intersect(array_keys($property->getDirty()), $reviewFields));

        if ($keyChanges !== [] && in_array($property->status, [PropertyStatus::Rented, PropertyStatus::Unavailable], true)) {
            throw ValidationException::withMessages([
                'status' => __('properties.errors.key_fields_locked', ['fields' => implode(', ', $keyChanges)]),
            ]);
        }

        return DB::transaction(function () use ($property, $attributes, $actor, $keyChanges): bool {
            $property->save();
            $this->syncAttributes($property, $attributes);

            if (in_array($property->status, [PropertyStatus::Approved, PropertyStatus::Rented, PropertyStatus::Unavailable], true)) {
                $blockers = $this->submissionBlockers($property);

                if ($blockers !== []) {
                    throw ValidationException::withMessages($blockers);
                }
            }

            ActivityLogger::log($actor, 'property.updated', $property, ['fields' => array_keys($property->getChanges())]);

            if ($property->status === PropertyStatus::Approved && $keyChanges !== []) {
                $this->transition($property, PropertyStatus::Pending, $actor, 'resubmitted', __('properties.history.key_fields_edited', ['fields' => implode(', ', $keyChanges)]));

                return true;
            }

            return false;
        });
    }

    /**
     * Reasons the listing cannot be submitted yet, keyed for the UI.
     *
     * @return array<string, string>
     */
    public function submissionBlockers(Property $property): array
    {
        $blockers = [];

        if (! $property->images()->exists()) {
            $blockers['blockers.images'] = __('properties.blockers.images');
        } elseif (! $property->images()->where('is_cover', true)->exists()) {
            $blockers['blockers.cover'] = __('properties.blockers.cover');
        }

        if ($property->latitude === null || $property->longitude === null) {
            $blockers['blockers.location'] = __('properties.blockers.location');
        }

        $filled = $property->attributeValues()->pluck('definition_id')->all();

        foreach ($this->definitionsFor($property->category_id) as $definition) {
            if ($definition['is_required'] && ! in_array($definition['id'], $filled, true)) {
                $blockers['blockers.attributes'] = __('properties.blockers.attributes');
                break;
            }
        }

        return $blockers;
    }

    /**
     * Reasons an admin cannot approve the listing.
     *
     * @return array<string, string>
     */
    public function approvalBlockers(Property $property): array
    {
        $blockers = [];

        if (! $property->owner()->first()?->isApproved()) {
            $blockers['approval.owner'] = __('properties.blockers.owner_not_approved');
        }

        return [...$blockers, ...$this->submissionBlockers($property)];
    }

    /**
     * @throws ValidationException
     */
    public function submit(Property $property, User $actor): void
    {
        $blockers = $this->submissionBlockers($property);

        if ($blockers !== []) {
            throw ValidationException::withMessages($blockers);
        }

        $this->transition($property, PropertyStatus::Pending, $actor, 'submitted', null, ['rejection_reason' => null]);
    }

    /**
     * @throws ValidationException
     */
    public function approve(Property $property, User $admin, ?string $note = null): void
    {
        $blockers = $this->approvalBlockers($property);

        if ($blockers !== []) {
            throw ValidationException::withMessages($blockers);
        }

        $now = now();

        $this->transition($property, PropertyStatus::Approved, $admin, 'approved', $note, [
            'approved_at' => $now,
            'approved_by' => $admin->id,
            'published_at' => $property->published_at ?? $now,
            'expires_at' => $now->copy()->addDays((int) config('varatiya.listing.expiry_days')),
            'rejection_reason' => null,
        ]);

        $property->owner->notify(new PropertyApprovedNotification($property->id, $property->title));
    }

    public function reject(Property $property, User $admin, string $reason): void
    {
        $this->transition($property, PropertyStatus::Rejected, $admin, 'rejected', $reason, ['rejection_reason' => $reason]);

        $property->owner->notify(new PropertyRejectedNotification($property->id, $property->title, $reason));
    }

    public function requestChanges(Property $property, User $admin, string $message): void
    {
        $this->transition($property, PropertyStatus::ChangesRequested, $admin, 'changes_requested', $message, ['rejection_reason' => $message]);

        $property->owner->notify(new PropertyChangesRequestedNotification($property->id, $property->title, $message));
    }

    public function markRented(Property $property, User $actor): void
    {
        $this->transition($property, PropertyStatus::Rented, $actor, 'rented', null, ['rented_at' => now()]);
    }

    public function markUnavailable(Property $property, User $actor): void
    {
        $this->transition($property, PropertyStatus::Unavailable, $actor, 'unavailable');
    }

    /**
     * Put a rented/unavailable listing back on the market without re-review.
     * A lapsed expiry date is extended from now.
     */
    public function reactivate(Property $property, User $actor): void
    {
        $changes = ['rented_at' => null];

        if ($property->expires_at === null || $property->expires_at->isPast()) {
            $changes['expires_at'] = $this->newExpiry();
        }

        $this->transition($property, PropertyStatus::Approved, $actor, 'reactivated', null, $changes);
    }

    /**
     * Approved listings are extended from now; expired listings go back to review.
     */
    public function renew(Property $property, User $actor): void
    {
        if ($property->status === PropertyStatus::Expired) {
            $this->transition($property, PropertyStatus::Pending, $actor, 'renewed', __('properties.history.renewed'));

            return;
        }

        $property->forceFill(['expires_at' => $this->newExpiry()])->save();
        ActivityLogger::log($actor, 'property.renewed', $property, ['expires_at' => $property->expires_at?->toIso8601String()]);
    }

    /**
     * System expiry of an approved listing whose expiry date has passed.
     */
    public function expire(Property $property): void
    {
        $this->transition($property, PropertyStatus::Expired, null, 'expired', __('properties.history.expired'));

        $property->owner->notify(new PropertyExpiredNotification($property->id, $property->title));
    }

    /**
     * Archive the listing; `$softDelete` also hides it from the owner's lists.
     */
    public function archive(Property $property, User $actor, bool $softDelete = false): void
    {
        $this->transition($property, PropertyStatus::Archived, $actor, 'archived');

        if ($softDelete) {
            $property->delete();
        }
    }

    /**
     * Internal admin note: recorded in the history, never shown to the owner.
     */
    public function addNote(Property $property, User $admin, string $note): void
    {
        $this->recordHistory($property, $property->status, $property->status, $admin, $note, true);
        ActivityLogger::log($admin, 'property.note_added', $property);
    }

    /**
     * @param  array<string, mixed>  $changes  lifecycle columns to stamp with the new status
     *
     * @throws ValidationException
     */
    private function transition(Property $property, PropertyStatus $to, ?User $actor, string $action, ?string $note = null, array $changes = []): void
    {
        DB::transaction(function () use ($property, $to, $actor, $action, $note, $changes): void {
            $current = Property::withTrashed()->lockForUpdate()->findOrFail($property->id);
            $from = $current->status;

            if (! $from->canTransitionTo($to)) {
                throw ValidationException::withMessages([
                    'status' => __('properties.errors.invalid_transition', ['from' => $from->label(), 'to' => $to->label()]),
                ]);
            }

            $property->forceFill([...$changes, 'status' => $to])->save();
            $this->recordHistory($property, $from, $to, $actor, $note);
            ActivityLogger::log($actor, "property.{$action}", $property, [
                'from' => $from->value,
                'to' => $to->value,
                'note' => $note,
            ]);
        });
    }

    private function recordHistory(Property $property, ?PropertyStatus $from, PropertyStatus $to, ?User $actor, ?string $note = null, bool $internal = false): void
    {
        $history = new PropertyStatusHistory;
        $history->fill([
            'property_id' => $property->id,
            'from_status' => $from,
            'to_status' => $to,
            'changed_by' => $actor?->id,
            'note' => $note,
            'is_internal' => $internal,
        ])->save();
    }

    /**
     * Active attribute definitions of a category (from the cached reference data).
     *
     * @return list<array<string, mixed>>
     */
    private function definitionsFor(int $categoryId): array
    {
        foreach ($this->reference->categories() as $category) {
            if ($category['id'] === $categoryId) {
                return array_values((array) $category['attributes']);
            }
        }

        return [];
    }

    private function newExpiry(): CarbonInterface
    {
        return now()->addDays((int) config('varatiya.listing.expiry_days'));
    }

    /**
     * Replace the category attribute values of the listing.
     *
     * @param  array<int, string|null>  $values  keyed by attribute definition id
     */
    private function syncAttributes(Property $property, array $values): void
    {
        $allowed = array_column($this->definitionsFor($property->category_id), 'id');

        $property->attributeValues()
            ->where(function ($query) use ($property): void {
                $query->whereDoesntHave('definition')
                    ->orWhereHas('definition', fn ($definition) => $definition
                        ->whereNotNull('category_id')
                        ->where('category_id', '!=', $property->category_id));
            })
            ->delete();

        foreach ($allowed as $definitionId) {
            $value = $values[$definitionId] ?? null;

            if ($value === null || $value === '') {
                $property->attributeValues()->where('definition_id', $definitionId)->delete();

                continue;
            }

            PropertyAttribute::query()->updateOrCreate(
                ['property_id' => $property->id, 'definition_id' => $definitionId],
                ['value' => (string) $value],
            );
        }
    }

    /**
     * English slug part of the public URL. Bangla titles do not transliterate,
     * so non-ASCII text is dropped and short results fall back to category and place.
     */
    private function makeSlug(Property $property): string
    {
        $base = Str::slug(Str::limit((string) preg_replace('/[^\x20-\x7E]+/', ' ', $property->title), 90, ''));

        if (strlen($base) < 3) {
            $property->loadMissing(['category', 'upazila', 'district']);
            $place = $property->upazila_id !== null ? $property->upazila->slug : $property->district->slug;
            $base = Str::slug($property->category->slug.'-'.$place);
        }

        $slug = $base;

        while (Property::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }
}
