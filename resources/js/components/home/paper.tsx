import type { ReactNode } from 'react';
import { Person } from '@/components/art/People';
import type { CounterSource } from '@/types/home';

/** Cut-out figures of the pop-up map: a drawing, and the box (in %) that holds the number. */
export const PAPER: Record<
    CounterSource,
    { art: ReactNode; box: string; text: string }
> = {
    listings: {
        box: 'inset-x-[14%] top-[27%] bottom-[37%]',
        text: 'text-white',
        art: (
            <>
                <path
                    d="M30 40 100 6l70 34v120H30Z"
                    className="fill-brand-300"
                />
                <path d="M30 40h140v120H30Z" className="fill-paint-sky" />
                <path
                    d="M22 38 100 2l78 36v8H22Z"
                    className="fill-paint-cream"
                />
                <path d="M24 44h152v58H24Z" className="fill-paint-sky-deep" />
                {[40, 72, 116, 148].map((x) => (
                    <path
                        key={x}
                        d={`M${x} 112h16v18h-16Z`}
                        className="fill-paint-glow"
                    />
                ))}
                <path d="M90 122h22v38H90Z" className="fill-navy-900" />
            </>
        ),
    },
    owners: {
        box: 'left-[37%] right-[4%] top-[14%] bottom-[40%]',
        text: 'text-white',
        art: (
            <>
                <path
                    d="M100 96h8v64h-8Zm62 0h8v64h-8Z"
                    className="fill-paint-wood"
                />
                <path d="M70 18h124v82H70Z" className="fill-paint-wood" />
                <path d="M76 24h112v70H76Z" className="fill-brand-700" />
                <Person
                    x={38}
                    y={160}
                    scale={1.12}
                    top="fill-paint-brick-deep"
                    bottom="fill-paint-cream"
                    hands={[
                        [-20, 34],
                        [30, 4],
                    ]}
                />
                <path
                    d="M66 74a7 7 0 1 1 6 8l-2 14h-5l1-14Z"
                    className="fill-accent-500"
                />
            </>
        ),
    },
    renters: {
        box: 'inset-x-[14%] top-[50%] bottom-[11%]',
        text: 'text-white',
        art: (
            <>
                <Person
                    x={62}
                    y={140}
                    scale={1}
                    skin="#a96f47"
                    top="fill-paint-sky"
                />
                <Person
                    x={104}
                    y={146}
                    scale={1}
                    hair="scarf"
                    skin="#d9a27a"
                    top="fill-brand-600"
                />
                <Person
                    x={144}
                    y={142}
                    scale={0.95}
                    hair="long"
                    top="fill-accent-500"
                />
                <path
                    d="M22 80q78 12 156 0v66q-78 12-156 0Z"
                    className="fill-paint-rose-deep"
                />
                <Person
                    x={18}
                    y={160}
                    scale={0.86}
                    top="fill-paint-cream"
                    hands={[
                        [-18, 32],
                        [16, 10],
                    ]}
                />
                <Person
                    x={184}
                    y={160}
                    scale={0.8}
                    hair="long"
                    skin="#d9a27a"
                    top="fill-paint-brick"
                    hands={[
                        [-16, 10],
                        [18, 32],
                    ]}
                />
            </>
        ),
    },
    areas: {
        box: 'inset-x-[27%] top-[13%] bottom-[42%]',
        text: 'text-ink',
        art: (
            <>
                <path
                    d="M100 158C60 108 40 86 40 60a60 56 0 0 1 120 0c0 26-20 48-60 98Z"
                    className="fill-paint-brick"
                />
                <ellipse
                    cx="100"
                    cy="58"
                    rx="47"
                    ry="42"
                    className="fill-surface"
                />
            </>
        ),
    },
    verified: {
        box: 'inset-x-[24%] top-[19%] bottom-[34%]',
        text: 'text-white',
        art: (
            <>
                <path
                    d="M100 4c26 16 46 18 66 18 0 74-14 112-66 136-52-24-66-62-66-136 20 0 40-2 66-18Z"
                    className="fill-brand-300"
                />
                <path
                    d="M100 16c22 12 38 15 55 16-2 62-14 93-55 113-41-20-53-51-55-113 17-1 33-4 55-16Z"
                    className="fill-brand-700"
                />
                <path
                    d="m88 126 9 9 17-19"
                    fill="none"
                    className="stroke-paint-glow"
                    strokeWidth="6"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </>
        ),
    },
    rented: {
        box: 'left-[23%] right-[23%] top-[17%] bottom-[34%]',
        text: 'text-ink',
        art: (
            <>
                <path
                    d="M38 160V36Q38 6 68 6h64q30 0 30 30v124Z"
                    className="fill-paint-wood"
                />
                <path
                    d="M48 160V40q0-24 24-24h56q24 0 24 24v120Z"
                    className="fill-accent-500"
                />
                <path
                    d="M58 118h84v34H58Z"
                    fill="none"
                    className="stroke-paint-wood"
                    strokeWidth="3"
                />
                <circle cx="142" cy="108" r="5" className="fill-paint-wood" />
            </>
        ),
    },
};
