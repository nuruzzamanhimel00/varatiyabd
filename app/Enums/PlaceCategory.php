<?php

namespace App\Enums;

/**
 * The kinds of landmark the Place database holds (SRS 7.8), plus the everyday ones the map also shows.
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
    case Pharmacy = 'pharmacy';
    case Temple = 'temple';
    case Church = 'church';
    case Mazar = 'mazar';
    case Cemetery = 'cemetery';
    case Playground = 'playground';
    case Atm = 'atm';
    case Hotel = 'hotel';
    case PoliceStation = 'police_station';
    case FuelStation = 'fuel_station';
    case Other = 'other';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case): string => $case->value, self::cases());
    }
}
