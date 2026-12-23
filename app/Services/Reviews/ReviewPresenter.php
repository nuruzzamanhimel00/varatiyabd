<?php

namespace App\Services\Reviews;

use App\Models\Review;
use App\Models\User;

/**
 * Turns reviews into plain arrays for the browser. Text is sent as plain
 * strings (the UI renders it as text, never HTML) and the reviewer is shown
 * as a first name plus the initial of the last name only.
 */
final class ReviewPresenter
{
    /**
     * "Rahim Uddin" becomes "Rahim U."; a single name stays as it is.
     */
    public static function displayName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($parts === []) {
            return '?';
        }

        if (count($parts) === 1) {
            return $parts[0];
        }

        return $parts[0].' '.mb_substr($parts[count($parts) - 1], 0, 1).'.';
    }

    /**
     * A public review card.
     *
     * @return array{id: int, rating: int, title: string|null, body: string, reviewer: string, published_at: string|null, reply: array{body: string, at: string|null}|null, is_mine: bool, can_report: bool}
     */
    public static function publicReview(Review $review, ?User $viewer, bool $alreadyReported = false): array
    {
        $isMine = $viewer !== null && $viewer->getKey() === $review->reviewer_id;
        $isSeller = $viewer !== null && $viewer->getKey() === $review->seller_id;

        return [
            'id' => $review->getKey(),
            'rating' => $review->rating,
            'title' => $review->title,
            'body' => $review->body,
            'reviewer' => self::displayName((string) $review->reviewer?->name),
            'published_at' => ($review->published_at ?? $review->created_at)?->toIso8601String(),
            'reply' => $review->seller_reply === null ? null : [
                'body' => $review->seller_reply,
                'at' => $review->seller_replied_at?->toIso8601String(),
            ],
            'is_mine' => $isMine,
            'can_report' => $viewer !== null && ! $isMine && ! $isSeller && ! $alreadyReported,
        ];
    }
}
