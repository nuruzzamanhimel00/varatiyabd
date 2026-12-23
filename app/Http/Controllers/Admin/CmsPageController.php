<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\CmsPageImageRequest;
use App\Http\Requests\Cms\CmsPageRequest;
use App\Models\CmsPage;
use App\Models\User;
use App\Services\Cms\CmsPageImages;
use App\Services\Cms\CmsPageRenderer;
use App\Services\Cms\CmsPages;
use App\Services\Seo\StaticPages;
use App\Support\ActivityLogger;
use App\Support\DhakaTime;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Admin CRUD for information pages (`/admin/pages`): overrides of the built-in
 * pages (terms, privacy, ...) and custom pages served at /p/{slug}.
 *
 * @phpstan-import-type CmsContent from CmsPage
 */
class CmsPageController extends Controller
{
    private const PER_PAGE = 15;

    private const STATES = [CmsPage::STATE_LIVE, CmsPage::STATE_SCHEDULED, CmsPage::STATE_DRAFT];

    public function __construct(
        private readonly CmsPages $pages,
        private readonly CmsPageImages $images,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CmsPage::class);

        $validated = $request->validate([
            'status' => ['nullable', 'in:all,'.implode(',', self::STATES)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $status = $validated['status'] ?? 'all';
        $search = trim(str_replace(['%', '_'], '', (string) ($validated['q'] ?? '')));

        $paginator = CmsPage::query()
            ->when($status === CmsPage::STATE_LIVE, fn ($query) => $query->live())
            ->when($status === CmsPage::STATE_SCHEDULED, fn ($query) => $query
                ->where('status', CmsPageStatus::Published->value)
                ->where('published_at', '>', now()))
            ->when($status === CmsPage::STATE_DRAFT, fn ($query) => $query->where('status', CmsPageStatus::Draft->value))
            ->when($search !== '', function ($query) use ($search): void {
                $like = "%{$search}%";

                $query->where(fn ($inner) => $inner
                    ->where('slug', 'like', $like)
                    ->orWhere('title_bn', 'like', $like)
                    ->orWhere('title_en', 'like', $like));
            })
            ->with('updater:id,name')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $paginator->through(fn (CmsPage $page): array => $this->row($page));

        $overrides = CmsPage::query()->where('kind', CmsPageKind::Builtin->value)->get()->keyBy('slug');

        return Inertia::render('admin/pages/index', [
            'pages' => $paginator,
            'filters' => ['status' => $status, 'q' => $search],
            'counts' => [
                'all' => CmsPage::query()->count(),
                CmsPage::STATE_LIVE => CmsPage::query()->live()->count(),
                CmsPage::STATE_SCHEDULED => CmsPage::query()->where('status', CmsPageStatus::Published->value)->where('published_at', '>', now())->count(),
                CmsPage::STATE_DRAFT => CmsPage::query()->where('status', CmsPageStatus::Draft->value)->count(),
            ],
            'states' => self::STATES,
            'builtin' => collect(CmsPages::overridable())
                ->map(function (string $routeName, string $slug) use ($overrides): array {
                    $override = $overrides->get($slug);

                    return [
                        'slug' => $slug,
                        'title' => $this->pages->langDefaults($slug, Locale::current())['title'],
                        'url' => Locale::route($routeName, absolute: false),
                        'override_id' => $override?->getKey(),
                        'state' => $override?->state(),
                    ];
                })
                ->values()
                ->all(),
        ]);
    }

    /**
     * A blank custom page, or (with `?slug=terms`) a built-in page prefilled with its current default text.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        Gate::authorize('create', CmsPage::class);

        $slug = (string) $request->query('slug', '');

        if ($slug === '') {
            return Inertia::render('admin/pages/form', $this->formProps(null, null));
        }

        abort_unless(CmsPages::isOverridable($slug), 404);

        $existing = CmsPage::query()->where('slug', $slug)->first();

        if ($existing !== null) {
            return to_route('admin.pages.edit', ['cmsPage' => $existing->getKey()]);
        }

        return Inertia::render('admin/pages/form', $this->formProps(null, $slug));
    }

    public function store(CmsPageRequest $request): RedirectResponse
    {
        Gate::authorize('create', CmsPage::class);

        /** @var User $admin */
        $admin = $request->user();

        $page = DB::transaction(fn (): CmsPage => CmsPage::query()->create([
            ...$request->pageAttributes(null),
            'updated_by' => $admin->getKey(),
        ]));

        ActivityLogger::log($admin, 'cms_page.created', $page, [
            'slug' => $page->slug,
            'kind' => $page->kind->value,
            'state' => $page->state(),
        ]);

        return to_route('admin.pages.edit', ['cmsPage' => $page->getKey()])->with('success', __('cms.flash.created'));
    }

    public function edit(CmsPage $cmsPage): Response
    {
        Gate::authorize('update', $cmsPage);

        return Inertia::render('admin/pages/form', $this->formProps($cmsPage, null));
    }

    public function update(CmsPageRequest $request, CmsPage $cmsPage): RedirectResponse
    {
        Gate::authorize('update', $cmsPage);

        /** @var User $admin */
        $admin = $request->user();
        $previous = $cmsPage->state();

        $cmsPage->fill([...$request->pageAttributes($cmsPage), 'updated_by' => $admin->getKey()]);

        $changed = array_values(array_diff(array_keys($cmsPage->getDirty()), ['updated_by', 'status', 'published_at']));

        DB::transaction(fn () => $cmsPage->save());

        $this->logChange($admin, $cmsPage, $previous, $changed);

        return back()->with('success', __('cms.flash.updated'));
    }

    public function publish(Request $request, CmsPage $cmsPage): RedirectResponse
    {
        Gate::authorize('update', $cmsPage);

        /** @var User $admin */
        $admin = $request->user();

        if ($cmsPage->isCustom() && CmsPages::isEmptyContent(CmsPages::normaliseContent($cmsPage->content_bn)) && trim((string) $cmsPage->lead_bn) === '') {
            return back()->with('error', __('cms.validation.content_required'));
        }

        $previous = $cmsPage->state();

        $cmsPage->forceFill([
            'status' => CmsPageStatus::Published,
            'published_at' => now(),
            'updated_by' => $admin->getKey(),
        ])->save();

        $this->logChange($admin, $cmsPage, $previous, []);

        return back()->with('success', __('cms.flash.published'));
    }

    public function unpublish(Request $request, CmsPage $cmsPage): RedirectResponse
    {
        Gate::authorize('update', $cmsPage);

        /** @var User $admin */
        $admin = $request->user();
        $previous = $cmsPage->state();

        $cmsPage->forceFill([
            'status' => CmsPageStatus::Draft,
            'published_at' => null,
            'updated_by' => $admin->getKey(),
        ])->save();

        $this->logChange($admin, $cmsPage, $previous, []);

        return back()->with('success', __('cms.flash.unpublished'));
    }

    /**
     * Deleting a custom page removes it; deleting a built-in override restores the default text.
     */
    public function destroy(Request $request, CmsPage $cmsPage): RedirectResponse
    {
        Gate::authorize('delete', $cmsPage);

        /** @var User $admin */
        $admin = $request->user();

        ActivityLogger::log($admin, 'cms_page.deleted', $cmsPage, [
            'slug' => $cmsPage->slug,
            'kind' => $cmsPage->kind->value,
        ]);

        $imagePath = $cmsPage->og_image_path;
        $reset = ! $cmsPage->isCustom();

        DB::transaction(fn () => $cmsPage->delete());
        $this->images->delete($imagePath);

        return to_route('admin.pages.index')->with('success', $reset ? __('cms.flash.reset') : __('cms.flash.deleted'));
    }

    /**
     * Shows the page whatever its status, marked noindex, so an admin can check it before publishing.
     */
    public function preview(Request $request, CmsPage $cmsPage, CmsPageRenderer $renderer): SymfonyResponse
    {
        Gate::authorize('view', $cmsPage);

        $custom = $cmsPage->isCustom();
        $routeName = $custom ? 'pages.custom.show' : StaticPages::all()[$cmsPage->slug] ?? 'home';

        $response = $renderer
            ->render(
                $cmsPage->slug,
                $custom ? $this->pages->customContent($cmsPage) : $this->pages->staticContent($cmsPage->slug, $cmsPage),
                $routeName,
                $custom ? ['slug' => $cmsPage->slug] : [],
                preview: true,
                previewState: $cmsPage->state(),
            )
            ->toResponse($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    public function storeImage(CmsPageImageRequest $request, CmsPage $cmsPage): RedirectResponse
    {
        Gate::authorize('update', $cmsPage);

        /** @var User $admin */
        $admin = $request->user();

        $cmsPage->forceFill([
            'og_image_path' => $this->images->replace($cmsPage, $request->file('og_image')),
            'updated_by' => $admin->getKey(),
        ])->save();

        ActivityLogger::log($admin, 'cms_page.image_updated', $cmsPage, ['slug' => $cmsPage->slug]);

        return back()->with('success', __('cms.flash.image_saved'));
    }

    public function destroyImage(Request $request, CmsPage $cmsPage): RedirectResponse
    {
        Gate::authorize('update', $cmsPage);

        /** @var User $admin */
        $admin = $request->user();

        $this->images->delete($cmsPage->og_image_path);
        $cmsPage->forceFill(['og_image_path' => null, 'updated_by' => $admin->getKey()])->save();

        ActivityLogger::log($admin, 'cms_page.image_removed', $cmsPage, ['slug' => $cmsPage->slug]);

        return back()->with('success', __('cms.flash.image_removed'));
    }

    /**
     * One audit entry per kind of change: a state transition and/or an edit.
     *
     * @param  list<string>  $changed  Edited field names (never their content).
     */
    private function logChange(User $admin, CmsPage $page, string $previousState, array $changed): void
    {
        $state = $page->state();

        if ($state !== $previousState) {
            $action = match ($state) {
                CmsPage::STATE_LIVE => 'cms_page.published',
                CmsPage::STATE_SCHEDULED => 'cms_page.scheduled',
                default => 'cms_page.unpublished',
            };

            ActivityLogger::log($admin, $action, $page, [
                'slug' => $page->slug,
                'from' => $previousState,
                'to' => $state,
            ]);
        }

        if ($changed !== []) {
            ActivityLogger::log($admin, 'cms_page.updated', $page, ['slug' => $page->slug, 'fields' => $changed]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(CmsPage $page): array
    {
        $title = $page->{'title_'.Locale::current()} ?: $page->title_bn;

        if (! $page->isCustom() && ($title === null || $title === '')) {
            $title = $this->pages->langDefaults($page->slug, Locale::current())['title'];
        }

        return [
            'id' => $page->getKey(),
            'slug' => $page->slug,
            'kind' => $page->kind->value,
            'state' => $page->state(),
            'title' => $title ?: $page->slug,
            'show_in_footer' => $page->show_in_footer,
            'published_at' => $page->published_at?->toIso8601String(),
            'updated_at' => $page->updated_at?->toIso8601String(),
            'updated_by' => $page->updater?->name,
            'url' => $this->publicUrl($page),
        ];
    }

    private function publicUrl(CmsPage $page): string
    {
        return $page->isCustom()
            ? Locale::route('pages.custom.show', ['slug' => $page->slug], false)
            : Locale::route(StaticPages::all()[$page->slug] ?? 'home', absolute: false);
    }

    /**
     * Props of the create/edit form. With no page, a blank custom page, or (given a
     * built-in `$builtinSlug`) that page prefilled with its default text.
     *
     * @return array<string, mixed>
     */
    private function formProps(?CmsPage $page, ?string $builtinSlug): array
    {
        $slug = $page === null ? $builtinSlug : $page->slug;
        $builtin = $page !== null ? ! $page->isCustom() : $builtinSlug !== null;

        $defaults = $builtin && $slug !== null
            ? ['bn' => $this->pages->langDefaults($slug, 'bn'), 'en' => $this->pages->langDefaults($slug, 'en')]
            : null;

        return [
            'page' => $page !== null ? $this->formData($page) : $this->blankForm($builtinSlug, $defaults),
            'defaults' => $defaults,
            'is_new' => $page === null,
            'reserved_slugs' => CmsPages::reservedSlugs(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(CmsPage $page): array
    {
        $local = $page->published_at?->setTimezone(DhakaTime::TIMEZONE)->format(CmsPageRequest::LOCAL_FORMAT);

        return [
            'id' => $page->getKey(),
            'slug' => $page->slug,
            'kind' => $page->kind->value,
            'state' => $page->state(),
            'publication' => match ($page->state()) {
                CmsPage::STATE_LIVE => 'published',
                CmsPage::STATE_SCHEDULED => 'scheduled',
                default => 'draft',
            },
            'published_at' => $page->state() === CmsPage::STATE_DRAFT ? '' : (string) $local,
            'title_bn' => $page->title_bn ?? '',
            'title_en' => $page->title_en ?? '',
            'lead_bn' => $page->lead_bn ?? '',
            'lead_en' => $page->lead_en ?? '',
            'content_bn' => CmsPages::normaliseContent($page->content_bn),
            'content_en' => CmsPages::normaliseContent($page->content_en),
            'seo_title_bn' => $page->seo_title_bn ?? '',
            'seo_title_en' => $page->seo_title_en ?? '',
            'seo_description_bn' => $page->seo_description_bn ?? '',
            'seo_description_en' => $page->seo_description_en ?? '',
            'show_in_footer' => $page->show_in_footer,
            'sort_order' => $page->sort_order,
            'is_legal_draft' => $page->is_legal_draft,
            'og_image_url' => $this->pages->imageUrl($page),
            'public_url' => $this->publicUrl($page),
            'updated_at' => $page->updated_at?->toIso8601String(),
            'updated_by' => $page->updater?->name,
        ];
    }

    /**
     * @param  array<string, array{title: string, lead: string, description: string, content: CmsContent}>|null  $defaults
     * @return array<string, mixed>
     */
    private function blankForm(?string $builtinSlug, ?array $defaults): array
    {
        $emptyContent = ['sections' => [], 'faqs' => []];

        return [
            'id' => null,
            'slug' => $builtinSlug ?? '',
            'kind' => $builtinSlug === null ? CmsPageKind::Custom->value : CmsPageKind::Builtin->value,
            'state' => CmsPage::STATE_DRAFT,
            'publication' => 'draft',
            'published_at' => '',
            'title_bn' => $defaults['bn']['title'] ?? '',
            'title_en' => $defaults['en']['title'] ?? '',
            'lead_bn' => $defaults['bn']['lead'] ?? '',
            'lead_en' => $defaults['en']['lead'] ?? '',
            'content_bn' => $defaults['bn']['content'] ?? $emptyContent,
            'content_en' => $defaults['en']['content'] ?? $emptyContent,
            'seo_title_bn' => '',
            'seo_title_en' => '',
            'seo_description_bn' => $defaults['bn']['description'] ?? '',
            'seo_description_en' => $defaults['en']['description'] ?? '',
            'show_in_footer' => false,
            'sort_order' => 0,
            'is_legal_draft' => $builtinSlug !== null && in_array($builtinSlug, StaticPages::legalDrafts(), true),
            'og_image_url' => null,
            'public_url' => null,
            'updated_at' => null,
            'updated_by' => null,
        ];
    }
}
