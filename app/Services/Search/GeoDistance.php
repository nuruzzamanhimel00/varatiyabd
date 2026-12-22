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
     * SQL expression giving the distance in km to a point, with its three bindings.
     *
     * @return array{0: string, 1: list<float>}
     */
    public static function sql(float $lat, float $lng, string $latColumn = 'properties.latitude', string $lngColumn = 'properties.longitude'): array
    {
        self::ensureSqliteFunctions();

        $expression = '(2 * '.self::EARTH_RADIUS_KM.' * asin(sqrt('
            ."pow(sin((radians({$latColumn}) - radians(?)) / 2), 2) + "
            ."cos(radians(?)) * cos(radians({$latColumn})) * pow(sin((radians({$lngColumn}) - radians(?)) / 2), 2)"
            .')))';

        return [$expression, [$lat, $lat, $lng]];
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
     * Make the math functions available on SQLite connections that lack them.
     */
    private static function ensureSqliteFunctions(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $pdo = DB::connection()->getPdo();
        self::$registered ??= new WeakMap;

        if (isset(self::$registered[$pdo]) || ! method_exists($pdo, 'sqliteCreateFunction')) {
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
