<?php

namespace App\Enums;

/**
 * The icon and colour family of a listing marker on the map search page.
 * Categories are editable in the admin panel, so an unknown subcategory falls
 * back to its category and an unknown category to {@see self::House}.
 */
enum MapMarkerType: string
{
    case House = 'house';
    case Flat = 'flat';
    case Room = 'room';
    case Mess = 'mess';
    case Sublet = 'sublet';
    case Shop = 'shop';
    case Office = 'office';
    case Warehouse = 'warehouse';

    public static function fromSlugs(?string $category, ?string $subcategory): self
    {
        return match ($subcategory) {
            'flat-apartment' => self::Flat,
            'full-house' => self::House,
            'single-room', 'bachelor-room', 'family-room' => self::Room,
            'mess', 'hostel' => self::Mess,
            'sublet' => self::Sublet,
            default => match ($category) {
                'commercial' => self::Shop,
                'office' => self::Office,
                'industrial' => self::Warehouse,
                default => self::House,
            },
        };
    }
}
