<?php

namespace App\Services;

use App\Enums\PropertyStatus;
use App\Enums\VisitStatus;
use App\Models\District;
use App\Models\Inquiry;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\PropertyReport;
use App\Models\PropertyView;
use App\Models\SupportTicket;
use App\Models\Upazila;
use App\Models\User;
use App\Models\VisitRequest;
use App\Support\DhakaTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Aggregate platform analytics for the admin Analytics page (SRS 23).
 *
 * Only counts and public listing titles leave this class: no names, emails or
 * phone numbers, and no per-seller ranking. Days are Asia/Dhaka calendar days
 * (see {@see DhakaTime}); every window is a half-open `[start, end)` range of
 * UTC timestamps. Results are cached for five minutes per range.
 *
 * Snapshot sections (listings by status, by category, by location) describe
 * the marketplace right now; everything else covers the selected range.
 *
 * @phpstan-type Kpi array{current: int, previous: int, change: float|null}
 * @phpstan-type Point array{date: string, value: int}
 * @phpstan-type Location array{district_bn: string, district_en: string, upazila_bn: string|null, upazila_en: string|null, total: int}
 * @phpstan-type Summary array{
 *     range: int,
 *     from: string,
 *     to: string,
 *     generated_at: string,
 *     kpis: array<string, Kpi>,
 *     series: array<string, list<Point>>,
 *     funnel: list<array{key: string, count: int}>,
 *     top_properties: list<array{id: int, title: string, slug: string, status: string, public: bool, views: int}>,
 *     top_locations: array{listings: list<Location>, views: list<Location>},
 *     categories: list<array{name_bn: string, name_en: string, total: int}>,
 *     statuses: array<string, int>
 * }
 */
class AdminAnalytics
{
    /** @var list<int> */
    public const RANGES = [7, 30, 90];

    public const DEFAULT_RANGE = 30;

    public const CACHE_SECONDS = 300;

    public const TOP_LIMIT = 10;

    private const CACHE_PREFIX = 'admin.analytics.range.';

    /**
     * Anything but 7, 30 or 90 becomes the default range.
     */
    public static function normaliseRange(mixed $value): int
    {
        $range = is_scalar($value) && filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : 0;

        return in_array($range, self::RANGES, true) ? $range : self::DEFAULT_RANGE;
    }

    /**
     * @return Summary
     */
    public static function summary(int $range): array
    {
        $range = self::normaliseRange($range);

        /** @var Summary */
        return Cache::remember(self::CACHE_PREFIX.$range, self::CACHE_SECONDS, fn (): array => self::compute($range));
    }

    /**
     * Drop every cached range (used by tests and after bulk changes).
     */
    public static function forget(): void
    {
        foreach (self::RANGES as $range) {
            Cache::forget(self::CACHE_PREFIX.$range);
        }
    }

    /**
     * @return Summary
     */
    private static function compute(int $range): array
    {
        $firstDay = DhakaTime::startOfToday()->subDays($range - 1);
        $end = DhakaTime::startOfToday()->addDay();
        $previousStart = $firstDay->subDays($range);

        $start = $firstDay->utc();
        $endUtc = $end->utc();
        $previousStartUtc = $previousStart->utc();

        $kpis = [
            'users' => self::compare(User::query(), 'created_at', $previousStartUtc, $start, $endUtc),
            'listings' => self::compare(Property::withTrashed(), 'created_at', $previousStartUtc, $start, $endUtc),
            'approved' => self::compare(Property::withTrashed(), 'approved_at', $previousStartUtc, $start, $endUtc),
            'views' => self::compare(PropertyView::query(), 'viewed_at', $previousStartUtc, $start, $endUtc),
            'inquiries' => self::compare(Inquiry::query(), 'created_at', $previousStartUtc, $start, $endUtc),
            'visits' => self::compare(VisitRequest::query(), 'created_at', $previousStartUtc, $start, $endUtc),
            'tickets' => self::compare(SupportTicket::query(), 'created_at', $previousStartUtc, $start, $endUtc),
            'reports' => self::compare(PropertyReport::query(), 'created_at', $previousStartUtc, $start, $endUtc),
        ];

        $acceptedVisits = VisitRequest::query()
            ->whereIn('status', [VisitStatus::Accepted->value, VisitStatus::Completed->value])
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $endUtc)
            ->count();

        return [
            'range' => $range,
            'from' => $firstDay->toDateString(),
            'to' => $end->subDay()->toDateString(),
            'generated_at' => CarbonImmutable::now()->toIso8601String(),
            'kpis' => $kpis,
            'series' => [
                'views' => self::dailySeries(PropertyView::query(), 'viewed_at', $firstDay, $range, $start, $endUtc),
                'inquiries' => self::dailySeries(Inquiry::query(), 'created_at', $firstDay, $range, $start, $endUtc),
                'listings' => self::dailySeries(Property::withTrashed(), 'created_at', $firstDay, $range, $start, $endUtc),
                'users' => self::dailySeries(User::query(), 'created_at', $firstDay, $range, $start, $endUtc),
            ],
            'funnel' => [
                ['key' => 'views', 'count' => $kpis['views']['current']],
                ['key' => 'inquiries', 'count' => $kpis['inquiries']['current']],
                ['key' => 'visits', 'count' => $kpis['visits']['current']],
                ['key' => 'accepted', 'count' => $acceptedVisits],
            ],
            'top_properties' => self::topProperties($start, $endUtc),
            'top_locations' => [
                'listings' => self::topLocationsByListings(),
                'views' => self::topLocationsByViews($start, $endUtc),
            ],
            'categories' => self::categories(),
            'statuses' => self::statuses(),
        ];
    }

    /**
     * Counts for the selected range and for the equal period before it.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return Kpi
     */
    private static function compare(Builder $query, string $column, CarbonImmutable $previousStart, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $current = (clone $query)->where($column, '>=', $start)->where($column, '<', $end)->count();
        $previous = (clone $query)->where($column, '>=', $previousStart)->where($column, '<', $start)->count();

        return [
            'current' => $current,
            'previous' => $previous,
            'change' => $previous === 0 ? null : round(($current - $previous) / $previous * 100, 1),
        ];
    }

    /**
     * One point per Dhaka calendar day in the range, zero where nothing happened.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  literal-string  $column
     * @return list<Point>
     */
    private static function dailySeries(Builder $query, string $column, CarbonImmutable $firstDay, int $range, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $bucket = DhakaTime::dayExpression($column);

        $counts = $query
            ->where($column, '>=', $start)
            ->where($column, '<', $end)
            ->selectRaw("{$bucket} as bucket, count(*) as total")
            ->groupBy('bucket')
            ->toBase()
            ->pluck('total', 'bucket');

        $points = [];

        for ($offset = 0; $offset < $range; $offset++) {
            $date = $firstDay->addDays($offset)->toDateString();
            $points[] = ['date' => $date, 'value' => (int) ($counts[$date] ?? 0)];
        }

        return $points;
    }

    /**
     * Most viewed listings in the range. Admins see every status; the status
     * and a public flag are returned so the page can say which are live.
     *
     * @return list<array{id: int, title: string, slug: string, status: string, public: bool, views: int}>
     */
    private static function topProperties(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $views = PropertyView::query()
            ->selectRaw('property_id, count(*) as total')
            ->where('viewed_at', '>=', $start)
            ->where('viewed_at', '<', $end)
            ->groupBy('property_id')
            ->orderByDesc('total')
            ->orderBy('property_id')
            ->limit(self::TOP_LIMIT * 2)
            ->toBase()
            ->pluck('total', 'property_id');

        if ($views->isEmpty()) {
            return [];
        }

        $properties = Property::query()
            ->whereIn('id', $views->keys()->all())
            ->get(['id', 'title', 'slug', 'status'])
            ->keyBy('id');

        $rows = [];

        foreach ($views as $propertyId => $total) {
            $property = $properties->get($propertyId);

            if ($property === null) {
                continue;
            }

            $rows[] = [
                'id' => $property->id,
                'title' => $property->title,
                'slug' => $property->slug,
                'status' => $property->status->value,
                'public' => $property->status->isPubliclyVisible(),
                'views' => (int) $total,
            ];

            if (count($rows) === self::TOP_LIMIT) {
                break;
            }
        }

        return $rows;
    }

    /**
     * @return list<Location>
     */
    private static function topLocationsByListings(): array
    {
        $rows = Property::query()
            ->selectRaw('district_id, upazila_id, count(*) as total')
            ->where('status', PropertyStatus::Approved->value)
            ->groupBy('district_id', 'upazila_id')
            ->orderByDesc('total')
            ->orderBy('district_id')
            ->orderBy('upazila_id')
            ->limit(self::TOP_LIMIT)
            ->toBase()
            ->get();

        return self::nameLocations(self::locationRows($rows));
    }

    /**
     * @return list<Location>
     */
    private static function topLocationsByViews(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = PropertyView::query()
            ->join('properties', 'properties.id', '=', 'property_views.property_id')
            ->whereNull('properties.deleted_at')
            ->where('property_views.viewed_at', '>=', $start)
            ->where('property_views.viewed_at', '<', $end)
            ->selectRaw('properties.district_id as district_id, properties.upazila_id as upazila_id, count(*) as total')
            ->groupBy('properties.district_id', 'properties.upazila_id')
            ->orderByDesc('total')
            ->orderBy('properties.district_id')
            ->orderBy('properties.upazila_id')
            ->limit(self::TOP_LIMIT)
            ->toBase()
            ->get();

        return self::nameLocations(self::locationRows($rows));
    }

    /**
     * Typed (district, upazila, total) rows from raw query results.
     *
     * @param  Collection<int, \stdClass>  $rows
     * @return list<array{district_id: int, upazila_id: int|null, total: int}>
     */
    private static function locationRows(Collection $rows): array
    {
        $typed = [];

        foreach ($rows as $row) {
            $upazila = data_get($row, 'upazila_id');

            $typed[] = [
                'district_id' => (int) data_get($row, 'district_id'),
                'upazila_id' => $upazila === null ? null : (int) $upazila,
                'total' => (int) data_get($row, 'total'),
            ];
        }

        return $typed;
    }

    /**
     * Attach Bangla and English names to (district, upazila, total) rows.
     *
     * @param  list<array{district_id: int, upazila_id: int|null, total: int}>  $rows
     * @return list<Location>
     */
    private static function nameLocations(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $districtIds = array_values(array_unique(array_column($rows, 'district_id')));
        $upazilaIds = array_values(array_unique(array_filter(array_column($rows, 'upazila_id'), fn (?int $id): bool => $id !== null)));

        $districts = District::query()->whereIn('id', $districtIds)->get(['id', 'name_bn', 'name_en'])->keyBy('id');
        $upazilas = Upazila::query()->whereIn('id', $upazilaIds)->get(['id', 'name_bn', 'name_en'])->keyBy('id');

        $locations = [];

        foreach ($rows as $row) {
            $district = $districts->get($row['district_id']);
            $upazila = $row['upazila_id'] === null ? null : $upazilas->get($row['upazila_id']);

            $locations[] = [
                'district_bn' => $district->name_bn ?? '',
                'district_en' => $district->name_en ?? '',
                'upazila_bn' => $upazila?->name_bn,
                'upazila_en' => $upazila?->name_en,
                'total' => $row['total'],
            ];
        }

        return $locations;
    }

    /**
     * Live (approved) listings per category, largest first.
     *
     * @return list<array{name_bn: string, name_en: string, total: int}>
     */
    private static function categories(): array
    {
        $totals = Property::query()
            ->selectRaw('category_id, count(*) as total')
            ->where('status', PropertyStatus::Approved->value)
            ->groupBy('category_id')
            ->toBase()
            ->pluck('total', 'category_id');

        if ($totals->isEmpty()) {
            return [];
        }

        $categories = PropertyCategory::query()
            ->whereIn('id', $totals->keys()->all())
            ->get(['id', 'name_bn', 'name_en']);

        $rows = $categories
            ->map(fn (PropertyCategory $category): array => [
                'name_bn' => $category->name_bn,
                'name_en' => $category->name_en,
                'total' => (int) $totals[$category->id],
            ])
            ->sortBy([['total', 'desc'], ['name_en', 'asc']])
            ->all();

        return array_values($rows);
    }

    /**
     * Listings (not deleted) per status, every status present.
     *
     * @return array<string, int>
     */
    private static function statuses(): array
    {
        $counts = Property::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        $statuses = [];

        foreach (PropertyStatus::cases() as $status) {
            $statuses[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $statuses;
    }
}
