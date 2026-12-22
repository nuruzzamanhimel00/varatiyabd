<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoData;
use App\Services\Seo\StaticPages;
use App\Support\Locale;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The static information pages (about, contact, help, faq, how-it-works,
 * safety, terms, privacy). Text lives in `lang/{bn,en}/pages.php`; each page is
 * indexable with its own title and description, and the legal pages carry a
 * "draft - legal review pending" notice.
 */
class PageController extends Controller
{
    /**
     * `GET /{slug}` for every slug in {@see StaticPages}; the slug arrives as a route default.
     */
    public function show(Request $request): Response
    {
        $slug = (string) $request->route('page');

        abort_unless(StaticPages::exists($slug), 404);

        /** @var array<string, mixed> $text */
        $text = trans("pages.{$slug}");

        $routeName = StaticPages::all()[$slug];
        $title = (string) $text['title'];
        $sections = $this->sections($text['sections'] ?? []);
        $faqs = $this->faqs($text['faqs'] ?? []);

        return Inertia::render('public/pages/show', [
            'page' => $slug,
            'title' => $title,
            'lead' => (string) $text['lead'],
            'sections' => $sections,
            'faqs' => $faqs,
            'draft' => in_array($slug, StaticPages::legalDrafts(), true),
            'links' => $this->links($slug),
            'seo' => SeoData::make(
                title: SeoData::title($title),
                description: (string) $text['description'],
                routeName: $routeName,
                jsonLd: $this->jsonLd($title, $routeName, $faqs),
            ),
        ]);
    }

    /**
     * @return list<array{heading: string, paragraphs: list<string>, items: list<string>, steps: list<string>}>
     */
    private function sections(mixed $sections): array
    {
        $normalised = [];

        foreach (is_array($sections) ? $sections : [] as $section) {
            $normalised[] = [
                'heading' => (string) ($section['heading'] ?? ''),
                'paragraphs' => $this->strings($section['paragraphs'] ?? []),
                'items' => $this->strings($section['items'] ?? []),
                'steps' => $this->strings($section['steps'] ?? []),
            ];
        }

        return $normalised;
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function faqs(mixed $faqs): array
    {
        $normalised = [];

        foreach (is_array($faqs) ? $faqs : [] as $faq) {
            $normalised[] = [
                'question' => (string) ($faq['question'] ?? ''),
                'answer' => (string) ($faq['answer'] ?? ''),
            ];
        }

        return $normalised;
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_map(strval(...), $values)) : [];
    }

    /**
     * The other static pages, for the "related pages" list (label keys live in the JS nav dictionary).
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
     * Breadcrumbs (matching the visible ones) and, for the FAQ, FAQPage data
     * that repeats exactly the visible questions and answers.
     *
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    private function jsonLd(string $title, string $routeName, array $faqs): array
    {
        $graph = [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => __('pages.breadcrumbHome'), 'item' => SeoData::routeUrl('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => SeoData::routeUrl($routeName)],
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
