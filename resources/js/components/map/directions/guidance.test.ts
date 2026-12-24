import { expect, it } from 'vitest';
import { announcement, hasArrived, isOffRoute } from './guidance';

it('announces a turn twice, at distances that suit the speed', () => {
    expect(announcement(900, 'car')).toBeNull();
    expect(announcement(380, 'car')).toBe('far');
    expect(announcement(40, 'car')).toBe('near');
    expect(announcement(380, 'walk')).toBeNull();
    expect(announcement(50, 'walk')).toBe('far');
});

it('forgives an inaccurate position, within limits', () => {
    expect(isOffRoute(45, 10, 'car')).toBe(false);
    expect(isOffRoute(70, 10, 'car')).toBe(true);
    expect(isOffRoute(70, 80, 'car')).toBe(false);
    expect(isOffRoute(150, 2000, 'car')).toBe(true);
});

it('arrives close to the end, closer on foot', () => {
    expect(hasArrived(25, 'car')).toBe(true);
    expect(hasArrived(25, 'walk')).toBe(false);
});
