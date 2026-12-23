<?php

namespace App\Enums;

/**
 * The kinds of landmark the Place database holds (SRS 7.8).
 */
enum PlaceCategory: string
{
    case School = 'school';
    case College = 'college';
    case University = 'university';
    case Hospital = 'hospital';
    case Clinic = 'clinic';
    case Market = 'market';
    case ShoppingMall = 'shopping_mall';
    case Mosque = 'mosque';
    case Park = 'park';
    case BusStand = 'bus_stand';
    case RailwayStation = 'railway_station';
    case MetroStation = 'metro_station';
    case Bank = 'bank';
    case Restaurant = 'restaurant';
    case GovernmentOffice = 'government_office';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
