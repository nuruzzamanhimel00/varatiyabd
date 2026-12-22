<?php

namespace App\Enums;

enum ReportReason: string
{
    case FakeProperty = 'fake_property';
    case IncorrectInformation = 'incorrect_information';
    case WrongLocation = 'wrong_location';
    case DuplicateListing = 'duplicate_listing';
    case AlreadyRented = 'already_rented';
    case SuspiciousSeller = 'suspicious_seller';
    case InappropriateContent = 'inappropriate_content';
    case Other = 'other';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::FakeProperty => 'Fake property',
            self::IncorrectInformation => 'Incorrect information',
            self::WrongLocation => 'Wrong location',
            self::DuplicateListing => 'Duplicate listing',
            self::AlreadyRented => 'Already rented',
            self::SuspiciousSeller => 'Suspicious seller',
            self::InappropriateContent => 'Inappropriate content',
            self::Other => 'Other',
        };
    }
}
