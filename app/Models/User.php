<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string|null $phone
 * @property CarbonImmutable|null $phone_verified_at
 * @property string $password
 * @property UserStatus $status
 * @property string $locale
 * @property string|null $bio
 * @property string|null $address
 * @property string|null $avatar_path
 * @property CarbonImmutable|null $admin_verified_at
 * @property CarbonImmutable|null $approved_at
 * @property int|null $approved_by
 * @property string|null $status_reason
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone', 'locale', 'bio', 'address', 'avatar_path'])]
#[Hidden(['password', 'remember_token', 'status_reason', 'approved_by'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The model's default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'locale' => 'bn',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'admin_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'status' => UserStatus::class,
            'password' => 'hashed',
        ];
    }

    /**
     * Locale used for queued notifications and emails sent to this user.
     */
    public function preferredLocale(): string
    {
        return $this->locale;
    }

    /**
     * Determine whether the user holds the given role.
     */
    public function hasRole(UserRole $role): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains(fn (UserRoleAssignment $assignment): bool => $assignment->role === $role);
        }

        return $this->roles()->where('role', $role->value)->exists();
    }

    /**
     * Grant a role to the user; granting a role already held is a no-op.
     */
    public function assignRole(UserRole $role): void
    {
        $this->roles()->firstOrCreate(['role' => $role->value]);
        $this->unsetRelation('roles');
    }

    /**
     * Revoke a role from the user.
     */
    public function removeRole(UserRole $role): void
    {
        $this->roles()->where('role', $role->value)->delete();
        $this->unsetRelation('roles');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isSeller(): bool
    {
        return $this->hasRole(UserRole::Seller);
    }

    public function isBuyer(): bool
    {
        return $this->hasRole(UserRole::Buyer);
    }

    /**
     * Whether the account has been approved and may use the platform.
     */
    public function isApproved(): bool
    {
        return $this->status === UserStatus::Approved;
    }

    /**
     * Whether an admin has verified this user (drives the "Admin Verified" badge).
     */
    public function isAdminVerified(): bool
    {
        return $this->admin_verified_at !== null;
    }

    /**
     * @return HasMany<UserRoleAssignment, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /**
     * @return HasMany<Favourite, $this>
     */
    public function favourites(): HasMany
    {
        return $this->hasMany(Favourite::class);
    }

    /**
     * @return BelongsToMany<Property, $this>
     */
    public function favouriteProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'favourites')->withTimestamps();
    }

    /**
     * Inquiries this user sent as a buyer.
     *
     * @return HasMany<Inquiry, $this>
     */
    public function sentInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'buyer_id');
    }

    /**
     * Inquiries this user received as a seller.
     *
     * @return HasMany<Inquiry, $this>
     */
    public function receivedInquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'seller_id');
    }

    /**
     * Reports this user filed against listings.
     *
     * @return HasMany<PropertyReport, $this>
     */
    public function propertyReports(): HasMany
    {
        return $this->hasMany(PropertyReport::class, 'reporter_id');
    }
}
