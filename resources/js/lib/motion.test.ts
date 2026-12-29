import { expect, test } from 'vite-plus/test';
import { glowFor, rentalCost } from './home';
import { countAt, stagger, tiltAt } from './motion';

test('counts up from zero and ends on the exact number', () => {
    expect(countAt(1807, 0, 1000)).toBe(0);
    expect(countAt(1807, -50, 1000)).toBe(0);
    expect(countAt(1807, 500, 1000)).toBeGreaterThan(1500);
    expect(countAt(1807, 999, 1000)).toBeLessThanOrEqual(1807);
    expect(countAt(1807, 5000, 1000)).toBe(1807);
});

test('leans evenly to both sides and never past the edge', () => {
    expect([tiltAt(0, 10), tiltAt(0.5, 10), tiltAt(1, 10)]).toEqual([-5, 0, 5]);
    expect(tiltAt(4, 10)).toBe(5);
});

test('stops adding delay after the last staggered item', () => {
    expect([stagger(0, 60), stagger(3, 60), stagger(40, 60)]).toEqual([
        '0ms',
        '180ms',
        '480ms',
    ]);
});

test('lights at least one window while a listing fits the budget', () => {
    expect(glowFor(0, 40)).toBe(0);
    expect(glowFor(0, 0)).toBe(0);
    expect(glowFor(1, 400)).toBeGreaterThan(0.1);
    expect(glowFor(20, 40)).toBe(0.5);
    expect(glowFor(40, 40)).toBe(1);
});

test('adds one-off costs once and the rest every month', () => {
    expect(rentalCost(30000, 12000, 1)).toEqual({ first: 42000, total: 42000 });
    expect(rentalCost(30000, 12000, 12)).toEqual({
        first: 42000,
        total: 174000,
    });
});
