/**
 * Whether a results ad follows the card at `index` (0-based): after every 6th
 * card, at most two per page, and never after the last card.
 */
export function isAdBreak(index: number, total: number): boolean {
    const position = index + 1;

    return position % 6 === 0 && position <= 12 && position < total;
}
