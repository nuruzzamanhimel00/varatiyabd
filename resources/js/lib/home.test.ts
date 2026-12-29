import { expect, test } from 'vite-plus/test';
import type { PropertyCardData } from '@/types/property';
import { heroSearchParams, slideAt, withoutFeatured } from './home';

const categories = [
    {
        id: 1,
        slug: 'residential',
        name: 'R',
        icon: null,
        subcategories: [{ id: 5, slug: 'mess', name: 'M' }],
    },
];
const empty = {
    category: '',
    subcategory: '',
    division: null,
    district: null,
    maxRent: '',
};

test('leaves empty hero fields out of the search address', () => {
    expect(heroSearchParams(empty, categories)).toEqual({});
});

test('sends every chosen hero field, with the category of the type', () => {
    expect(
        heroSearchParams(
            {
                ...empty,
                subcategory: 'mess',
                division: 3,
                district: 9,
                maxRent: '15000',
            },
            categories,
        ),
    ).toEqual({
        category: 'residential',
        subcategory: 'mess',
        division: 3,
        district: 9,
        max_rent: 15000,
    });
});

test('wraps the slides at both ends', () => {
    expect([slideAt(2, 1, 3), slideAt(0, -1, 3), slideAt(0, 1, 1)]).toEqual([
        0, 2, 0,
    ]);
});

test('does not repeat featured listings under latest', () => {
    const cards = [1, 2, 3, 4].map((id) => ({ id }) as PropertyCardData);

    expect(
        withoutFeatured(cards, [cards[1]], 2).map((card) => card.id),
    ).toEqual([1, 3]);
});
