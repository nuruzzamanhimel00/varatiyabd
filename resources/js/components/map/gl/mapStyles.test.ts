import type { StyleSpecification } from 'maplibre-gl';
import { expect, test } from 'vite-plus/test';
import { boundsOf, circleRing } from './geometry';
import {
    hybridStyle,
    rasterTiles,
    withBuildings3d,
    withLabels,
} from './mapStyles';

const style: StyleSpecification = {
    version: 8,
    sources: { tiles: { type: 'vector', url: 'https://example.com' } },
    layers: [
        { id: 'bg', type: 'background' },
        {
            id: 'blocks',
            type: 'fill-extrusion',
            source: 'tiles',
            'source-layer': 'building',
        },
        {
            id: 'town',
            type: 'symbol',
            source: 'tiles',
            'source-layer': 'place',
            layout: { 'text-field': ['get', 'name:nonlatin'] },
        },
        {
            id: 'shield',
            type: 'symbol',
            source: 'tiles',
            'source-layer': 'transportation_name',
            layout: { 'text-field': ['get', 'ref'] },
        },
    ],
};

test('Leaflet tile templates become plain tile URLs', () => {
    expect(rasterTiles('https://t.org/{z}/{x}/{y}{r}.png')).toEqual([
        'https://t.org/{z}/{x}/{y}.png',
    ]);
    expect(rasterTiles('https://{s}.t.org/{z}')).toEqual([
        'https://a.t.org/{z}',
        'https://b.t.org/{z}',
        'https://c.t.org/{z}',
    ]);
});

test('name labels follow the language and road numbers are left alone', () => {
    const layers = withLabels(style, 'bn').layers;

    expect(JSON.stringify(layers[2])).toContain('name:bn');
    expect(JSON.stringify(withLabels(style, 'en').layers[2])).not.toContain(
        'name:bn',
    );
    expect(layers[3]).toEqual(style.layers[3]);
});

test('3D buildings can be switched on and off', () => {
    expect(withBuildings3d(style, false).layers[1].layout?.visibility).toBe(
        'none',
    );
    expect(withBuildings3d(style, true).layers[1].layout?.visibility).toBe(
        'visible',
    );
});

test('the satellite style keeps only names above the pictures', () => {
    const hybrid = hybridStyle(style, {
        url: 'https://s/{z}',
        attribution: '',
    });

    expect(hybrid.layers.map((layer) => layer.id)).toEqual([
        'satellite',
        'town',
    ]);
});

test('a circle ring is closed and has the right size', () => {
    const ring = circleRing({ lat: 23.8, lng: 90.4 }, 10);
    const box = boundsOf(ring.map(([lng, lat]) => ({ lat, lng })));

    expect(ring[0]).toEqual(ring.at(-1));
    expect((box?.north ?? 0) - 23.8).toBeCloseTo(10 / 111.19, 3);
    expect(boundsOf([])).toBeNull();
});
