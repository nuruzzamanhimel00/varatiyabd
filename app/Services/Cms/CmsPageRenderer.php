<?php

namespace App\Services\Cms;

use App\Services\Seo\SeoData;
use App\Services\Seo\StaticPages;
use App\Support\Locale;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the one information-page view (`public/pages/show`) for built-in
 * pages, custom pages and the admin preview, so all three look and behave alike.
 *
 * @phpstan-import-type PageContent from CmsPages
 */
final class CmsPageRenderer
{
    public function __construct(private readonly SectionFigures $figures) {}

    /**
     * @param  PageContent  $content
     * @param  array<string, mixed>  $routeParameters
     */
    public function render(string $slug, array $content, string $routeName, array $routeParameters = [], bool $preview = false, ?string $previewState = null): Response
    {
        $title = $content['title'];

        return Inertia::render('public/pages/show', [
            'page' => $slug,
            'title' => $title,
            'lead' => $content['lead'],
            'sections' => $content['sections'],
            'faqs' => $content['faqs'],
            'draft' => $content['draft'],
            'preview' => $preview ? ['state' => $previewState] : null,
            'extra' => $this->figures->forPlace($slug),
            'links' => $this->links($slug),
            'seo' => SeoData::make(
                title: SeoData::title($content['seo_title']),
                description: $content['description'],
                routeName: $routeName,
                routeParameters: $routeParameters,
                noindex: $preview,
                nofollow: $preview,
                image: $content['image'],
                jsonLd: $preview ? null : $this->jsonLd($title, $routeName, $routeParameters, $content['faqs']),
            ),
        ]);
    }

    /**
     * The built-in pages, for the "related pages" list (label keys live in the JS nav dictionary).
     *
     * @return list<array{slug: string, url: string}>
     */
    private function links(string $current): array
    {
        $links = [];

        foreach (StaticPages::all() as $slug => $routeName) {
            if ($slug !== $current) {
                $links[] = ['slug' => $slug, 'url' => Locale::route($routeName, absolute: false)];
            }
        }

        return $links;
    }

    /**
     * Breadcrumbs (matching the visible ones) and, when there are FAQs, FAQPage
     * data that repeats exactly the visible questions and answers.
     *
     * @param  array<string, mixed>  $routeParameters
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    private function jsonLd(string $title, string $routeName, array $routeParameters, array $faqs): array
    {
        $graph = [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => __('pages.breadcrumbHome'), 'item' => SeoData::routeUrl('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => SeoData::routeUrl($routeName, $routeParameters)],
                ],
            ],
        ];

        if ($faqs !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ], $faqs),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }
}
