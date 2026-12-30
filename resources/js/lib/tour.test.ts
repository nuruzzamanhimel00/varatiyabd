import { expect, test } from 'vite-plus/test';
import {
    chaptersOf,
    holeFor,
    parseProgress,
    parseRecord,
    placeCard,
    placeOf,
    serializeRecord,
    stopAfter,
    stopNear,
    STOPS,
} from './tour';

test('remembers a finished and a skipped tour', () => {
    const now = new Date('2026-12-30T10:00:00Z');

    for (const status of ['completed', 'skipped'] as const) {
        expect(parseRecord(serializeRecord(status, now))).toEqual({
            version: 1,
            status,
            at: '2026-12-30T10:00:00.000Z',
        });
    }
});

test('takes damaged or foreign storage as a first visit', () => {
    for (const value of [
        null,
        '',
        'true',
        '{',
        '[]',
        '{"version":0,"status":"completed"}',
        '{"version":1,"status":"maybe"}',
    ]) {
        expect(parseRecord(value)).toBeNull();
    }
});

test('continues only at a stop that exists', () => {
    expect(
        parseProgress('{"stage":"running","stop":"areas","missing":["nav",3]}'),
    ).toEqual({ stage: 'running', stop: 'areas', missing: ['nav'] });
    expect(parseProgress('{"stage":"running","stop":"gone"}')).toBeNull();
    expect(parseProgress('{"stage":"idle","stop":"areas"}')).toBeNull();
    expect(parseProgress('nonsense')).toBeNull();
});

test('knows the pages in both languages', () => {
    expect(
        ['/', '/en', '/en/?a=1', '/properties?page=2', '/en/properties'].map(
            placeOf,
        ),
    ).toEqual(['home', 'home', 'home', 'properties', 'properties']);
    expect(
        ['/map-search', '/en/properties/12-flat', '/category/x', '/help'].map(
            placeOf,
        ),
    ).toEqual(['map', 'listing', 'other', 'other']);
});

test('walks forward and back and stops at both ends', () => {
    const last = STOPS[STOPS.length - 1];

    expect(stopAfter(STOPS, 'nav', 1)?.id).toBe('categories');
    expect(stopAfter(STOPS, 'categories', -1)?.id).toBe('nav');
    expect(stopAfter(STOPS, 'nav', -1)).toBeNull();
    expect(stopAfter(STOPS, last.id, 1)).toBeNull();
});

test('finds the closest stop on the page the visitor went to', () => {
    expect(stopNear(STOPS, 'filters', 'home')?.id).toBe('search');
    expect(stopNear(STOPS, 'search', 'properties')?.id).toBe('filters');
    expect(stopNear(STOPS, 'search', 'other')).toBeNull();
});

test('counts only the chapters that have something to show', () => {
    expect(chaptersOf(STOPS)[0]).toBe('welcome');
    expect(
        chaptersOf(STOPS.filter((stop) => stop.chapter !== 'home')),
    ).not.toContain('home');
});

const view = { width: 1280, height: 800 };
const card = { width: 360, height: 300 };

test('keeps the lit-up part inside the window', () => {
    expect(holeFor({ x: -20, y: 700, width: 2000, height: 900 }, view)).toEqual(
        { x: 4, y: 692, width: 1272, height: 104 },
    );
});

test('puts the card beside the hole without covering it', () => {
    const left = placeCard(
        { x: 20, y: 100, width: 300, height: 500 },
        card,
        view,
        false,
    );
    const right = placeCard(
        { x: 900, y: 100, width: 300, height: 100 },
        card,
        view,
        false,
    );
    const wide = placeCard(
        { x: 10, y: 10, width: 1260, height: 60 },
        card,
        view,
        false,
    );

    expect(left.x).toBe(336);
    expect(right.x).toBe(524);
    expect(wide.y).toBe(86);
});

test('stays in the window when nothing fits, and at the bottom of a phone', () => {
    const full = { x: 4, y: 4, width: 1272, height: 792 };

    expect(placeCard(full, card, view, false)).toEqual({ x: 904, y: 484 });
    expect(
        placeCard(
            full,
            { width: 359, height: 300 },
            { width: 375, height: 667 },
            true,
        ),
    ).toEqual({ x: 8, y: 359 });
});
