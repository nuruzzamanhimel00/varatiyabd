import { expect, test } from 'vite-plus/test';
import { formatRentShort } from './format';

test.each([
    [900, '৳৯০০', '৳900'],
    [15000, '৳১৫ হাজার', '৳15K'],
    [15500, '৳১৫.৫ হাজার', '৳15.5K'],
    [99960, '৳১ লাখ', '৳1 lakh'],
    [150000, '৳১.৫ লাখ', '৳1.5 lakh'],
    [12000000, '৳১.২ কোটি', '৳1.2 crore'],
])('shortens %i taka', (amount, bangla, english) => {
    expect(formatRentShort(amount, 'bn').replace('\u00a0', ' ')).toBe(bangla);
    expect(formatRentShort(amount, 'en').replace('\u00a0', ' ')).toBe(english);
});
