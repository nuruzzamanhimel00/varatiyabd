<?php

namespace App\Http\Middleware;

use App\Enums\PageBannerKey;
use App\Http\Resources\Public\Localized;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Services\Ads;
use App\Services\Cms\CmsPages;
use App\Services\Cms\PageBanners;
use App\Services\Map\MapSettings;
use App\Services\ReferenceData;
use App\Services\Search\DiscoveryStats;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * Only an explicit, trimmed user is shared: never the full model.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $map = app(MapSettings::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'locale' => app()->getLocale(),
            'auth' => [
                'user' => $user === null ? null : $this->sharedUser($user),
            ],
            'flash' => fn (): array => ! $request->hasSession() ? [] : array_filter([
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'info' => $request->session()->get('info'),
            ]),
            'unreadNotifications' => fn (): int => $user?->unreadNotifications()->count() ?? 0,
            'settings' => fn (): array => app(Settings::class)->publicSettings(),
            'ads' => fn (): ?array => app(Ads::class)->shared(),
            'cmsFooterPages' => fn (): array => app(CmsPages::class)->footerLinks(),
            'siteNav' => fn (): array => $this->siteNav(),
            'banner' => fn (): ?array => $this->banner($request),
            'config' => [
                'currency' => config('varatiya.currency.symbol'),
                'radiusOptions' => $map->radiusOptions(),
                'defaultRadius' => $map->defaultRadius(),
                'map' => [
                    'tileUrl' => config('varatiya.map.tile_url'),
                    'attribution' => config('varatiya.map.attribution'),
                    'center' => $map->center(),
                    'zoom' => $map->zoom(),
                ],
            ],
        ];
    }

    /**
     * The drawn banner of this page, for the public pages that have one.
     *
     * @return array<string, mixed>|null
     */
    private function banner(Request $request): ?array
    {
        $name = $request->route()?->getName();
        $key = PageBannerKey::forRoute($name === null ? null : Str::chopStart($name, 'en.'));

        return $key === null ? null : app(PageBanners::class)->present($key);
    }

    /**
     * Categories and areas for the public menu and footer (all from cached lists).
     *
     * @return array{categories: list<array{slug: string, name: string}>, areas: list<array{kind: string, slug: string, name: string}>}
     */
    private function siteNav(): array
    {
        $categories = [];

        foreach (app(ReferenceData::class)->categories() as $category) {
            $categories[] = [
                'slug' => (string) $category['slug'],
                'name' => Localized::pick($category['name_bn'], $category['name_en']) ?? (string) $category['slug'],
            ];
        }

        return [
            'categories' => $categories,
            'areas' => array_map(
                fn (array $area): array => ['kind' => $area['kind'], 'slug' => $area['slug'], 'name' => $area['name']],
                app(DiscoveryStats::class)->popularAreas(),
            ),
        ];
    }

    /**
     * @return array{id: int, name: string, email: string, roles: list<string>, status: string, avatar_url: string|null}
     */
    private function sharedUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => array_values($user->roles->map(fn (UserRoleAssignment $assignment): string => $assignment->role->value)->all()),
            'status' => $user->status->value,
            'avatar_url' => $user->avatar_path === null
                ? null
                : Storage::disk(config('varatiya.uploads.disk'))->url($user->avatar_path),
        ];
    }
}
