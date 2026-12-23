<?php

namespace App\Services\Reviews;

use App\Enums\ReviewStatus;
use App\Models\Review;
use Illuminate\Support\Facades\Cache;

/**
 * The rating summary of a seller, computed from approved reviews only and
 * cached per seller. The review observer drops the entry on every change, so
 * a hidden or rejected review never lingers in the average.
 */
final class ReviewStats
{
    private const TTL_SECONDS = 3600;

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    public function forSeller(int $sellerId): array
    {
        /** @var array{average: float, count: int, distribution: array<int, int>} */
        return Cache::remember(self::key($sellerId), self::TTL_SECONDS, fn (): array => $this->compute($sellerId));
    }

    public function forget(int $sellerId): void
    {
        Cache::forget(self::key($sellerId));
    }

    private static function key(int $sellerId): string
    {
        return "reviews.stats.{$sellerId}";
    }

    /**
     * @return array{average: float, count: int, distribution: array<int, int>}
     */
    private function compute(int $sellerId): array
    {
        $counts = Review::query()
            ->where('seller_id', $sellerId)
            ->where('status', ReviewStatus::Approved->value)
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $distribution = [];
        $sum = 0;
        $count = 0;

        for ($star = Review::MAX_RATING; $star >= Review::MIN_RATING; $star--) {
            $total = (int) ($counts[$star] ?? 0);
            $distribution[$star] = $total;
            $sum += $star * $total;
            $count += $total;
        }

        return [
            'average' => $count === 0 ? 0.0 : round($sum / $count, 1),
            'count' => $count,
            'distribution' => $distribution,
        ];
    }
}
