<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageBannerKey;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PageBannerRequest;
use App\Models\PageBanner;
use App\Models\User;
use App\Services\Cms\HomeImages;
use App\Services\Cms\PageBanners;
use App\Support\ActivityLogger;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Banners of the public pages in the admin panel (`/admin/page-banners`). Saving is live at once.
 * Every route is behind `role:admin`.
 *
 * @phpstan-import-type Banner from PageBanners
 */
class PageBannerController extends Controller
{
    public function __construct(
        private readonly PageBanners $banners,
        private readonly HomeImages $images,
    ) {}

    public function index(): Response
    {
        return Inertia::render('admin/page-banners/index', [
            'banners' => array_map($this->summary(...), $this->banners->all()),
        ]);
    }

    public function edit(PageBannerKey $banner): Response
    {
        $current = $this->banners->find($banner);

        return Inertia::render('admin/page-banners/edit', [
            'item' => [
                ...$this->summary($current),
                'title' => $current['title'],
                'subtitle' => $current['subtitle'],
                'image_url' => $this->images->urls($current['image'])['src'] ?? null,
            ],
            'arts' => PageBanners::ART,
        ]);
    }

    public function update(PageBannerRequest $request, PageBannerKey $banner): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $row = PageBanner::query()->firstOrNew(['key' => $banner->value]);
        $before = $row->image;
        $file = $request->file('file');
        $stored = $file instanceof UploadedFile ? $this->images->store($file, HomeImages::CARD, 'file') : null;

        try {
            $row->fill([
                ...$request->values(),
                'image' => $stored ?? ($request->boolean('keep_image') ? $before : null),
                'updated_by' => $admin->id,
            ])->save();
        } catch (Throwable $exception) {
            if ($stored !== null) {
                $this->images->delete($stored);
            }

            throw $exception;
        }

        if ($before !== null && $before !== $row->image) {
            $this->images->delete($before);
        }

        ActivityLogger::log($admin, 'page_banner.updated', $row, ['banner' => $banner->value]);

        return back()->with('success', __('banners.flash.saved'));
    }

    /**
     * Back to the built-in text and drawing; whether the banner shows stays as it is.
     */
    public function reset(Request $request, PageBannerKey $banner): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $row = PageBanner::query()->firstOrNew(['key' => $banner->value]);
        $before = $row->image;

        $row->fill(['title' => null, 'subtitle' => null, 'art' => null, 'image' => null, 'updated_by' => $admin->id])->save();

        if ($before !== null) {
            $this->images->delete($before);
        }

        ActivityLogger::log($admin, 'page_banner.reset', $row, ['banner' => $banner->value]);

        return back()->with('success', __('banners.flash.reset'));
    }

    /**
     * @param  Banner  $banner
     * @return array{key: string, name: string, visible: bool, customised: bool, art: string, url: string|null}
     */
    private function summary(array $banner): array
    {
        $route = $banner['key']->routeName();

        return [
            'key' => $banner['key']->value,
            'name' => __('banners.names.'.$banner['key']->value),
            'visible' => $banner['visible'],
            'customised' => $banner['customised'],
            'art' => $banner['art'],
            'url' => $route === null ? null : Locale::route($route, absolute: false),
        ];
    }
}
