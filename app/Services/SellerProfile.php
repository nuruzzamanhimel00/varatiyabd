<?php

namespace App\Services;

use App\Enums\PropertyStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the public may see about a seller. Only approved accounts holding the
 * seller role have a public profile; their active listings come from the
 * shared visibility scope, and "previous" listings are ones that were live
 * once and have since been rented or have run out. Drafts, pending, rejected
 * and archived listings are never part of a profile.
 */
final class SellerProfile
{
    /** Most previous listings shown on a profile. */
    public const PREVIOUS_LIMIT = 12;

    /**
     * The seller with this id, only if the account has a public profile.
     */
    public function findPublic(int $id): ?User
    {
        return User::query()
            ->whereKey($id)
            ->where('status', UserStatus::Approved->value)
            ->whereHas('roles', fn (Builder $roles) => $roles->where('role', UserRole::Seller->value))
            ->first();
    }

    /**
     * Publicly visible listings of the seller, newest first, with card relations.
     *
     * @return Builder<Property>
     */
    public function activeListings(User $seller): Builder
    {
        return Property::query()
            ->publiclyVisible()
            ->where('properties.user_id', $seller->getKey())
            ->with(app(PropertySearch::class)->cardRelations())
            ->orderByDesc('properties.published_at')
            ->orderByDesc('properties.id');
    }

    /**
     * Listings that were live once: rented, expired, or past their expiry date.
     *
     * @return Builder<Property>
     */
    public function previousListings(User $seller): Builder
    {
        return Property::query()
            ->where('properties.user_id', $seller->getKey())
            ->where(function (Builder $query): void {
                $query->whereIn('properties.status', [PropertyStatus::Rented->value, PropertyStatus::Expired->value])
                    ->orWhere(function (Builder $lapsed): void {
                        $lapsed->where('properties.status', PropertyStatus::Approved->value)
                            ->where('properties.expires_at', '<=', now());
                    });
            })
            ->orderByDesc('properties.published_at')
            ->orderByDesc('properties.id');
    }

    /**
     * Sellers with at least one publicly visible listing (their profile is indexable).
     *
     * @return Builder<User>
     */
    public function sellersWithPublicListings(): Builder
    {
        return User::query()
            ->where('status', UserStatus::Approved->value)
            ->whereHas('roles', fn (Builder $roles) => $roles->where('role', UserRole::Seller->value))
            ->whereIn('id', Property::query()->publiclyVisible()->select('properties.user_id'));
    }
}
