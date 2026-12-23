<?php

namespace App\Enums;

enum TicketCategory: string
{
    case AccountIssue = 'account_issue';
    case RegistrationIssue = 'registration_issue';
    case LoginIssue = 'login_issue';
    case PropertyListingIssue = 'property_listing_issue';
    case FakeListing = 'fake_listing';
    case SellerComplaint = 'seller_complaint';
    case BuyerComplaint = 'buyer_complaint';
    case TechnicalIssue = 'technical_issue';
    case Other = 'other';

    /**
     * Get the English fallback label.
     */
    public function label(): string
    {
        return match ($this) {
            self::AccountIssue => 'Account issue',
            self::RegistrationIssue => 'Registration issue',
            self::LoginIssue => 'Login issue',
            self::PropertyListingIssue => 'Property listing issue',
            self::FakeListing => 'Fake listing',
            self::SellerComplaint => 'Seller complaint',
            self::BuyerComplaint => 'Buyer complaint',
            self::TechnicalIssue => 'Technical issue',
            self::Other => 'Other',
        };
    }
}
