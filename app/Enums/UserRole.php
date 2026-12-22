<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Seller = 'seller';
    case Buyer = 'buyer';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Seller => 'Seller',
            self::Buyer => 'Buyer',
        };
    }

    /**
     * Roles a person may choose for themselves at registration.
     *
     * @return list<self>
     */
    public static function selfAssignable(): array
    {
        return [self::Seller, self::Buyer];
    }
}
