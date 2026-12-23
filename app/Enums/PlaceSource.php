<?php

namespace App\Enums;

/**
 * Where a place came from (SRS 7.9). Recorded for every row.
 */
enum PlaceSource: string
{
    case Manual = 'manual';
    case UserSubmitted = 'user_submitted';
    case Osm = 'osm';
    case Import = 'import';
}
