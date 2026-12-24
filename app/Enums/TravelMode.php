<?php

namespace App\Enums;

/**
 * Ways to travel that the map can find a route for. Bus, train and motorcycle are
 * left out on purpose: no free data source covers them in Bangladesh.
 */
enum TravelMode: string
{
    case Car = 'car';
    case Walk = 'walk';
    case Bicycle = 'bicycle';

    /** Name of the matching profile on the OSRM server. */
    public function osrmProfile(): string
    {
        return match ($this) {
            self::Car => 'car',
            self::Walk => 'foot',
            self::Bicycle => 'bike',
        };
    }

    /** Longest trip worth asking for, as the crow flies through every point. */
    public function maxKm(): int
    {
        return match ($this) {
            self::Car => 700,
            self::Walk => 50,
            self::Bicycle => 150,
        };
    }
}
