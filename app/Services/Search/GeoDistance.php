<?php

namespace App\Services\Search;

use Illuminate\Support\Facades\DB;
use PDO;
use WeakMap;

/**
 * Great-circle distance (haversine) and bounding-box helpers.
 *
 * The SQL expression only uses sin, cos, asin, sqrt, pow and radians, which
 * MySQL has natively. SQLite builds without the optional math extension get
 * the same functions registered from PHP on first use, so tests exercise the
 * very same SQL that production runs.
 */
final class GeoDistance
{
    public const EARTH_RADIUS_KM = 6371.0;

    /** Kilometres per degree of latitude (deliberately a touch low so boxes are supersets). */
    private const KM_PER_DEGREE = 111.045;

    /** Tolerance (1 mm) so a point exactly on the circle counts as inside. */
    public const BOUNDARY_TOLERANCE_KM = 0.000001;

    /** @var WeakMap<PDO, true>|null */
    private static ?WeakMap $registered = null;

    /**
     * Haversine distance in km from a point to a row, as a fixed SQL template.
     *
     * The three `?` placeholders take the values of bindings(). Everything about the point is worked
     * out once in PHP; `+ 0e0` makes each value a number, as PDO binds floats as text and MySQL
     * would otherwise convert that text again for every row.
     */
    public const SQL = '(2 * 6371.0 * asin(sqrt('
        .'pow(sin((radians(properties.latitude) - (? + 0e0)) / 2), 2) + '
        .'(? + 0e0) * cos(radians(properties.latitude)) * pow(sin((radians(properties.longitude) - (? + 0e0)) / 2), 2)'
        .')))';

    /**
     * Values for the placeholders of SQL: latitude in radians, its cosine, longitude in radians.
     *
     * @return list<float>
     */
    public static function bindings(float $lat, float $lng): array
    {
        self::ensureSqliteFunctions();

        return [deg2rad($lat), cos(deg2rad($lat)), deg2rad($lng)];
    }

    /**
     * Distance in km between two points (PHP twin of the SQL expression).
     */
    public static function between(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);
        $a = sin($deltaLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($a)));
    }

    /**
     * A lat/lng box that fully contains the circle of the given radius.
     *
     * @return array{south: float, north: float, west: float, east: float}
     */
    public static function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $deltaLat = $radiusKm / self::KM_PER_DEGREE;
        $cosine = max(cos(deg2rad(min(89.0, max(-89.0, $lat)))), 0.01);
        $deltaLng = $radiusKm / (self::KM_PER_DEGREE * $cosine);

        return [
            'south' => max(-90.0, $lat - $deltaLat),
            'north' => min(90.0, $lat + $deltaLat),
            'west' => max(-180.0, $lng - $deltaLng),
            'east' => min(180.0, $lng + $deltaLng),
        ];
    }

    /**
     * A lat/lng box that lies fully inside the circle: whatever is in it needs no distance check.
     *
     * @return array{south: float, north: float, west: float, east: float}
     */
    public static function innerBox(float $lat, float $lng, float $radiusKm): array
    {
        // Half the side of the square inside the circle, a little smaller to stay clear of its corners.
        $halfSide = $radiusKm * 0.70;
        $deltaLat = rad2deg($halfSide / self::EARTH_RADIUS_KM);
        // A degree of longitude is longest at the edge nearest the equator.
        $cosine = cos(deg2rad(max(0.0, abs($lat) - $deltaLat)));
        $deltaLng = rad2deg($halfSide / (self::EARTH_RADIUS_KM * max($cosine, 0.01)));

        return [
            'south' => $lat - $deltaLat,
            'north' => $lat + $deltaLat,
            'west' => $lng - $deltaLng,
            'east' => $lng + $deltaLng,
        ];
    }

    /**
     * Make the math functions available on SQLite connections that lack them.
     */
    private static function ensureSqliteFunctions(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $pdo = DB::connection()->getPdo();
        self::$registered ??= new WeakMap;

        if (isset(self::$registered[$pdo])) {
            return;
        }

        $unary = [
            'sin' => sin(...),
            'cos' => cos(...),
            'asin' => asin(...),
            'acos' => acos(...),
            'sqrt' => sqrt(...),
            'radians' => deg2rad(...),
        ];

        foreach ($unary as $name => $function) {
            $pdo->sqliteCreateFunction($name, static fn (mixed $x): ?float => $x === null ? null : $function((float) $x), 1);
        }

        $pdo->sqliteCreateFunction('pow', static fn (mixed $x, mixed $y): ?float => $x === null || $y === null ? null : (float) $x ** (float) $y, 2);

        self::$registered[$pdo] = true;
    }
}
