import { expect, it } from 'vitest';
import { hasKey } from '@/i18n';
import { POI_GROUPS, POI_GROUP_IDS, poiKind } from './poiGroups';
import { mergePois, poiFromPlace, poiFromTile, withRoom } from './pois';

it('sorts OpenStreetMap places into the groups of the menu', () => {
    expect(poiKind('hospital', 'clinic').group).toBe('hospital');
    expect(poiKind('place_of_worship', 'muslim')).toEqual({
        group: 'mosque',
        labelKey: 'places.category.mosque',
    });
    expect(poiKind('place_of_worship', 'hindu').group).toBe('worship');
    expect(poiKind('pitch', 'cricket').group).toBe('park');
    expect(poiKind('shop', 'tailor')).toEqual({
        group: null,
        labelKey: 'map.poi.shop',
    });
    expect(poiKind('something', 'new').labelKey).toBe('map.poi.other');
});

it('has a name for every group and its kinds', () => {
    for (const id of POI_GROUP_IDS) {
        expect(hasKey(`map.poi.group.${id}`)).toBe(true);

        for (const category of POI_GROUPS[id].categories) {
            expect(hasKey(`places.category.${category}`)).toBe(true);
        }
    }
});

const tile = (name: string, lat: number, lng: number, rank = 5) =>
    poiFromTile(
        { class: 'hospital', subclass: 'hospital', name, rank },
        [lng, lat],
        'bn',
    );
const own = poiFromPlace({
    id: 1,
    name: 'স্কয়ার হাসপাতাল',
    category: 'hospital',
    lat: 23.7525,
    lng: 90.3815,
});

it('names a place in the page language and survives a missing name', () => {
    const properties = {
        class: 'bank',
        subclass: 'bank',
        name: 'রূপালী ব্যাংক',
        name_en: 'Rupali Bank',
    };

    expect(poiFromTile(properties, [90, 23], 'bn').name).toBe('রূপালী ব্যাংক');
    expect(poiFromTile(properties, [90, 23], 'en').name).toBe('Rupali Bank');
    expect(poiFromTile({ class: 'atm' }, [90, 23], 'bn').name).toBeNull();
});

it('does not list the same place twice', () => {
    const merged = mergePois(
        [own],
        [
            tile('স্কয়ার হাসপাতাল', 23.7535, 90.3815),
            tile('Square Hospital', 23.7526, 90.3815),
            tile('অন্য হাসপাতাল', 23.76, 90.39),
            tile('অন্য হাসপাতাল', 23.76, 90.39),
        ],
    );

    expect(merged.map((poi) => poi.name)).toEqual(['স্কয়ার হাসপাতাল', 'অন্য হাসপাতাল']);
});

it('leaves out icons that would cover a more important one', () => {
    const near = [
        tile('A', 1, 1),
        tile('B', 1, 1.00001),
        tile('C', 1, 2),
        tile('D', 1, 3),
    ];
    const project = (poi: { lng: number }) => ({ x: poi.lng * 100, y: 0 });

    expect(withRoom(near, project, 40, 2).map((poi) => poi.name)).toEqual([
        'A',
        'C',
    ]);
});
