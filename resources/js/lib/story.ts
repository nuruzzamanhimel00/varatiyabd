/** People of the built-in film and the second their part starts. */
export const STORY_CAST = [
    { name: 'rashed', from: 22 },
    { name: 'nila', from: 52 },
    { name: 'salma', from: 70 },
    { name: 'zahid', from: 88 },
    { name: 'anwar', from: 101 },
] as const;

export type StoryPerson = (typeof STORY_CAST)[number]['name'];

/** Who the film is about from each second on; nobody during the opening, the logo and the end. */
const PARTS: [number, StoryPerson | null][] = [
    ...STORY_CAST.map(({ name, from }): [number, StoryPerson] => [from, name]),
    [119, null],
    [131, 'rashed'],
    [139, 'nila'],
    [148, 'salma'],
    [156, 'zahid'],
    [161, 'anwar'],
    [183, null],
];

export const personAt = (second: number): StoryPerson | null =>
    PARTS.findLast(([from]) => second >= from)?.[1] ?? null;
