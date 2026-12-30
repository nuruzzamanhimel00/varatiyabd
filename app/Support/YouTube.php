<?php

namespace App\Support;

/**
 * Reads the video id out of a pasted YouTube link. Only the id is ever stored, and the browser
 * builds the player address from it, so no other site can be framed.
 */
final class YouTube
{
    /** The only host the player is loaded from; it sets no cookies before the video plays. */
    public const PLAYER_ORIGIN = 'https://www.youtube-nocookie.com';

    private const HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

    public static function id(string $link): ?string
    {
        $link = trim($link);
        $parts = parse_url(preg_match('#^https?://#i', $link) === 1 ? $link : "https://{$link}");

        if ($parts === false) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $id = match (true) {
            $host === 'youtu.be' => explode('/', ltrim($path, '/'))[0],
            ! in_array($host, self::HOSTS, true) => null,
            rtrim($path, '/') === '/watch' => $query['v'] ?? null,
            preg_match('#^/(?:embed|shorts|live)/([^/]+)#', $path, $match) === 1 => $match[1],
            default => null,
        };

        return self::isId($id) ? $id : null;
    }

    /**
     * @phpstan-assert-if-true string $id
     */
    public static function isId(mixed $id): bool
    {
        return is_string($id) && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id) === 1;
    }
}
