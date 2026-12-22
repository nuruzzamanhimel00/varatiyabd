<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Helpers shared by the catalog admin controllers: unique slugs within a
 * parent and up/down reordering through `sort_order`.
 */
final class CatalogSupport
{
    /**
     * Build a slug that is unique among the given siblings.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $siblings  query already scoped to the parent
     */
    public static function uniqueSlug(Builder $siblings, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        $base = $base === '' ? 'item' : Str::limit($base, 140, '');
        $slug = $base;
        $suffix = 2;

        while ((clone $siblings)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Next free `sort_order` among the siblings.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $siblings
     */
    public static function nextSortOrder(Builder $siblings): int
    {
        return ((int) (clone $siblings)->max('sort_order')) + 1;
    }

    /**
     * Move one row a step up or down inside its siblings. The siblings are
     * renumbered 1..n first so rows that share a `sort_order` still move.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $siblings  query scoped to the parent, unordered
     * @return bool whether the row actually moved
     */
    public static function move(Builder $siblings, Model $item, string $direction): bool
    {
        return DB::transaction(function () use ($siblings, $item, $direction): bool {
            /** @var list<int> $ids */
            $ids = (clone $siblings)->orderBy('sort_order')->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all();

            $position = array_search((int) $item->getKey(), $ids, true);

            if ($position === false) {
                return false;
            }

            $target = $direction === 'up' ? $position - 1 : $position + 1;

            if (! isset($ids[$target])) {
                return false;
            }

            [$ids[$position], $ids[$target]] = [$ids[$target], $ids[$position]];

            foreach ($ids as $index => $id) {
                (clone $siblings)->whereKey($id)->update(['sort_order' => $index + 1]);
            }

            return true;
        });
    }
}
