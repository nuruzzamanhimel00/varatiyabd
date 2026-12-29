export type PersonProps = {
    /** Where the feet stand. */
    x: number;
    y: number;
    scale?: number;
    skin?: string;
    hair?: 'short' | 'long' | 'scarf';
    /** Tailwind fill classes. */
    top: string;
    bottom?: string;
    /** Where each hand reaches, relative to the shoulders. */
    hands?: [[number, number], [number, number]];
};

/** A simple standing figure, 120 units tall; part of a larger drawing. */
export function Person({
    x,
    y,
    scale = 1,
    skin = '#c68a5e',
    hair = 'short',
    top,
    bottom = 'fill-navy-800',
    hands = [
        [-20, 34],
        [20, 34],
    ],
}: PersonProps) {
    return (
        <g transform={`translate(${x} ${y}) scale(${scale})`}>
            <path
                d="M-12-46h10l-1 44h-9Zm14 0h10l0 44h-9Z"
                className={bottom}
            />
            <path
                d="M-15 0q0-5 6-5h7v5Zm17 0v-5h7q6 0 6 5Z"
                className="fill-navy-900"
            />
            {hair === 'long' ? (
                <path
                    d="M-17-104q0-18 17-18t17 18v26q-17 8-34 0Z"
                    fill="#2a1a12"
                />
            ) : null}
            <path
                d="M-17-74q0-8 8-8H9q8 0 8 8l2 34q-19 6-38 0Z"
                className={top}
            />
            {hands.map(([hx, hy], index) => {
                const sx = index === 0 ? -14 : 14;

                return (
                    <g key={index}>
                        <path
                            d={`M${sx} -76 L${hx + 4} ${-76 + hy} L${hx - 4} ${-70 + hy} L${sx - (index === 0 ? -5 : 5)} -62Z`}
                            className={top}
                        />
                        <circle cx={hx} cy={-72 + hy} r="5" fill={skin} />
                    </g>
                );
            })}
            <path d="M-4-88h8v9h-8Z" fill={skin} />
            <circle cx="0" cy="-101" r="14.5" fill={skin} />
            {hair === 'scarf' ? (
                <path
                    d="M0-119c13 0 19 9 18 20-1 10 0 18 3 23h-10c2-7 3-14 2-21-1-6-6-10-13-10s-12 4-13 10c-1 7 0 14 2 21h-10c3-5 4-13 3-23-1-11 5-20 18-20Z"
                    className="fill-paint-rose"
                />
            ) : (
                <path
                    d="M-15-102q-1-17 15-17t15 17q-5-9-15-9t-15 9Z"
                    fill="#2a1a12"
                />
            )}
            <circle cx="-5" cy="-101" r="1.7" fill="#1d1a17" />
            <circle cx="5" cy="-101" r="1.7" fill="#1d1a17" />
            <path
                d="M-4.5-95q4.5 4 9 0"
                fill="none"
                stroke="#5b2b1c"
                strokeWidth="1.6"
                strokeLinecap="round"
            />
        </g>
    );
}
