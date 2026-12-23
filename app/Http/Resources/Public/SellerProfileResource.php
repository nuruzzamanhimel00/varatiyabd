<?php

namespace App\Http\Resources\Public;

use App\Enums\PropertyStatus;
use App\Enums\VerificationLevel;
use App\Models\Property;
use App\Models\User;
use App\Support\SellerUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public seller profile. Deliberately has no email, phone, address or
 * status: contact goes through each listing's own contact flow.
 */
class SellerProfileResource extends JsonResource
{
    private int $activeCount = 0;

    private int $previousCount = 0;

    public function counts(int $active, int $previous): static
    {
        $this->activeCount = $active;
        $this->previousCount = $previous;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'name' => $user->name,
            'bio' => $user->bio,
            'avatar_url' => Localized::fileUrl($user->avatar_path),
            'member_since' => $user->created_at?->toIso8601String(),
            'verification' => self::verification($user),
            'active_count' => $this->activeCount,
            'previous_count' => $this->previousCount,
            'url' => SellerUrl::url($user, false),
        ];
    }

    /**
     * The one highest verification level of an account, for badges.
     *
     * @return array{level: string, is_admin_verified: bool}
     */
    public static function verification(User $user): array
    {
        $level = VerificationLevel::forUser($user);

        return [
            'level' => $level->value,
            'is_admin_verified' => $level === VerificationLevel::AdminVerified,
        ];
    }

    /**
     * A muted, non-linked row for a listing that is no longer available.
     *
     * @return array{id: int, title: string, category_name: string, location_label: string, monthly_rent: int, status: string}
     */
    public static function previousListing(Property $property): array
    {
        return [
            'id' => $property->id,
            'title' => $property->title,
            'category_name' => Localized::name($property->category) ?? '',
            'location_label' => PropertyCardResource::locationLabel($property),
            'monthly_rent' => $property->monthly_rent,
            'status' => $property->status === PropertyStatus::Rented ? 'rented' : 'expired',
        ];
    }
}
