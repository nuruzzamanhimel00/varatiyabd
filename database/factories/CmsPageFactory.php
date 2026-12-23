<?php

namespace Database\Factories;

use App\Enums\CmsPageKind;
use App\Enums\CmsPageStatus;
use App\Models\CmsPage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CmsPage>
 */
class CmsPageFactory extends Factory
{
    /**
     * Define the model's default state: a custom draft with both languages filled.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(2),
            'kind' => CmsPageKind::Custom,
            'status' => CmsPageStatus::Draft,
            'published_at' => null,
            'title_bn' => 'পরীক্ষামূলক পাতা '.fake()->unique()->numerify('###'),
            'title_en' => fake()->sentence(3),
            'lead_bn' => 'এটি একটি পরীক্ষামূলক পাতার ভূমিকা।',
            'lead_en' => fake()->sentence(),
            'content_bn' => [
                'sections' => [
                    ['heading' => 'প্রথম অংশ', 'paragraphs' => ['প্রথম অনুচ্ছেদ।'], 'items' => [], 'steps' => []],
                ],
                'faqs' => [],
            ],
            'content_en' => [
                'sections' => [
                    ['heading' => fake()->sentence(2), 'paragraphs' => [fake()->paragraph()], 'items' => [], 'steps' => []],
                ],
                'faqs' => [],
            ],
            'show_in_footer' => false,
            'sort_order' => 0,
            'is_legal_draft' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => CmsPageStatus::Published,
            'published_at' => now()->subMinute(),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => [
            'status' => CmsPageStatus::Published,
            'published_at' => now()->addDay(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => CmsPageStatus::Draft,
            'published_at' => null,
        ]);
    }

    /**
     * An override of a built-in page.
     */
    public function builtin(string $slug): static
    {
        return $this->state(fn (): array => [
            'slug' => $slug,
            'kind' => CmsPageKind::Builtin,
        ]);
    }

    public function inFooter(int $order = 0): static
    {
        return $this->state(fn (): array => ['show_in_footer' => true, 'sort_order' => $order]);
    }
}
