<?php

namespace App\Services;

use App\Support\Settings\Groups\AdsGroup;

/**
 * What the browser (and the ads.txt / CSP code) may know about the AdSense setup.
 *
 * Everything is derived from the `ads` settings group. Ads are active only when
 * the admin switched them on AND a well-formed publisher id exists, so a half
 * configured site behaves exactly like one without ads.
 */
final class Ads
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * The publisher id (`ca-pub-...`) while ads are on, otherwise null.
     */
    public function publisherId(): ?string
    {
        if (! $this->settings->bool('ads', 'enabled')) {
            return null;
        }

        $publisherId = $this->settings->string('ads', 'publisher_id');

        return $publisherId !== null && preg_match(AdsGroup::PUBLISHER_ID_PATTERN, $publisherId) === 1
            ? $publisherId
            : null;
    }

    public function isActive(): bool
    {
        return $this->publisherId() !== null;
    }

    /**
     * The numeric part of the publisher id for `/ads.txt` (`pub-<digits>`).
     */
    public function adsTxtLine(): ?string
    {
        $publisherId = $this->publisherId();

        return $publisherId === null
            ? null
            : 'google.com, pub-'.substr($publisherId, strlen('ca-pub-')).', DIRECT, f08c47fec0942fa0';
    }

    /**
     * The shared Inertia prop: null while ads are off, otherwise the publisher id and
     * every placement that is switched on and has a valid slot id.
     *
     * @return array{publisher_id: string, placements: array<string, array{slot: string, device: string}>}|null
     */
    public function shared(): ?array
    {
        $publisherId = $this->publisherId();

        if ($publisherId === null) {
            return null;
        }

        $placements = [];

        foreach (AdsGroup::PLACEMENTS as $placement) {
            $slot = $this->settings->string('ads', "{$placement}_slot");
            $device = $this->settings->string('ads', "{$placement}_device");

            if (! $this->settings->bool('ads', "{$placement}_enabled")
                || $slot === null
                || preg_match(AdsGroup::SLOT_PATTERN, $slot) !== 1) {
                continue;
            }

            $placements[$placement] = [
                'slot' => $slot,
                'device' => in_array($device, AdsGroup::DEVICES, true) ? $device : 'all',
            ];
        }

        return ['publisher_id' => $publisherId, 'placements' => $placements];
    }

    /**
     * Hosts Google's ad code needs per CSP directive, added only while ads are active.
     *
     * Compiled from Google's published tag guidance and AdSense integrator reports; Google
     * does not publish an official, stable list, so the policy stays report-only by default
     * and these are reviewed against real violation reports.
     *
     * @return array{script: list<string>, frame: list<string>, img: list<string>, connect: list<string>}
     */
    public function contentSecurityPolicySources(): array
    {
        return [
            'script' => [
                'https://pagead2.googlesyndication.com',
                'https://partner.googleadservices.com',
                'https://tpc.googlesyndication.com',
                'https://www.googletagservices.com',
                'https://googleads.g.doubleclick.net',
                'https://ep1.adtrafficquality.google',
                'https://ep2.adtrafficquality.google',
            ],
            'frame' => [
                'https://googleads.g.doubleclick.net',
                'https://tpc.googlesyndication.com',
                'https://pagead2.googlesyndication.com',
                'https://www.google.com',
                'https://*.adtrafficquality.google',
            ],
            'img' => [
                'https://pagead2.googlesyndication.com',
                'https://googleads.g.doubleclick.net',
                'https://tpc.googlesyndication.com',
                'https://www.google.com',
                'https://*.adtrafficquality.google',
            ],
            'connect' => [
                'https://pagead2.googlesyndication.com',
                'https://googleads.g.doubleclick.net',
                'https://tpc.googlesyndication.com',
                'https://*.adtrafficquality.google',
            ],
        ];
    }
}
