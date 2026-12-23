<?php

namespace App\Enums;

use App\Models\User;

/**
 * The single, highest verification status shown for an account (SRS 4.4, 15).
 *
 * "Admin Verified" means an admin checked the account's identity and contact
 * details. It never means the person's property ownership was verified.
 */
enum VerificationLevel: string
{
    case Unverified = 'unverified';
    case EmailVerified = 'email_verified';
    case PhoneVerified = 'phone_verified';
    case AdminVerified = 'admin_verified';

    /**
     * The highest level the account has reached.
     */
    public static function forUser(User $user): self
    {
        return match (true) {
            $user->admin_verified_at !== null => self::AdminVerified,
            $user->phone_verified_at !== null => self::PhoneVerified,
            $user->email_verified_at !== null => self::EmailVerified,
            default => self::Unverified,
        };
    }

    /**
     * Higher means more verified.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Unverified => 0,
            self::EmailVerified => 1,
            self::PhoneVerified => 2,
            self::AdminVerified => 3,
        };
    }

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Unverified',
            self::EmailVerified => 'Email verified',
            self::PhoneVerified => 'Phone verified',
            self::AdminVerified => 'Verified by VaratiyaBD admin',
        };
    }
}
