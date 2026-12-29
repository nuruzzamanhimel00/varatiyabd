import type { CategoryOption } from '@/types/discovery';
import type { PropertyCardData } from '@/types/property';

export type HeroSearchValues = {
    category: string;
    subcategory: string;
    division: number | null;
    district: number | null;
    maxRent: string;
};

/** Query of the property search page for the hero form; empty fields are left out. */
export function heroSearchParams(
    values: HeroSearchValues,
    categories: CategoryOption[],
): Record<string, string | number> {
    const params: Record<string, string | number> = {};
    // A type belongs to one category: name it too, so both filters show on the results page.
    const category =
        values.category ||
        categories.find((option) =>
            option.subcategories.some((sub) => sub.slug === values.subcategory),
        )?.slug;

    if (category) {
        params.category = category;
    }

    if (values.subcategory) {
        params.subcategory = values.subcategory;
    }

    if (values.division !== null) {
        params.division = values.division;
    }

    if (values.district !== null) {
        params.district = values.district;
    }

    if (values.maxRent) {
        params.max_rent = Number(values.maxRent);
    }

    return params;
}

/** Slide after moving by `delta`, wrapping at both ends. */
export function slideAt(current: number, delta: number, count: number): number {
    return count === 0 ? 0 : (current + delta + count) % count;
}

/** The newest listings without those already shown as featured. */
export function withoutFeatured(
    latest: PropertyCardData[],
    featured: PropertyCardData[],
    limit: number,
): PropertyCardData[] {
    const shown = new Set(featured.map((property) => property.id));

    return latest.filter((property) => !shown.has(property.id)).slice(0, limit);
}
