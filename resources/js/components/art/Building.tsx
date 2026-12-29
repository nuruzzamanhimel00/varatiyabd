import type { CSSProperties, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type BuildingKind =
    | 'house'
    | 'flat'
    | 'tower'
    | 'mess'
    | 'shop'
    | 'office'
    | 'warehouse';

/** Rows of windows. `lit` says which ones light up on load; the rest do on hover. */
function Windows({
    x,
    y,
    cols,
    rows,
    w = 14,
    h = 16,
    gapX = 10,
    gapY = 12,
    lit,
    delay,
}: {
    x: number;
    y: number;
    cols: number;
    rows: number;
    w?: number;
    h?: number;
    gapX?: number;
    gapY?: number;
    lit: (index: number) => boolean;
    delay: number;
}) {
    const total = cols * rows;

    return Array.from({ length: total }, (_, index) => {
        const box = {
            x: x + (index % cols) * (w + gapX),
            y: y + Math.floor(index / cols) * (h + gapY),
            width: w,
            height: h,
            rx: 1.5,
        };

        return (
            <g key={index}>
                <rect {...box} className="fill-navy-900/70" />
                <rect
                    {...box}
                    className={cn(
                        'pane fill-paint-glow',
                        lit(index) ? 'animate-light' : 'pane-late',
                    )}
                    style={
                        {
                            // Place in the order in which `glow` lights the windows.
                            '--pane': ((index * 7) % total) / total,
                            ...(lit(index) && {
                                animationDelay: `${delay + 500 + ((index * 7) % 11) * 110}ms`,
                            }),
                        } as CSSProperties
                    }
                />
            </g>
        );
    });
}

const SIZE: Record<BuildingKind, [number, number]> = {
    house: [110, 120],
    flat: [110, 230],
    tower: [96, 280],
    mess: [130, 180],
    shop: [140, 130],
    office: [120, 250],
    warehouse: [180, 130],
};

const DRAWING: Record<BuildingKind, (delay: number) => ReactNode> = {
    house: (delay) => (
        <>
            <path d="M4 58 55 14l51 44Z" className="fill-paint-brick-deep" />
            <path d="M78 22h12v24H78Z" className="fill-paint-wood" />
            <path d="M14 56h82v64H14Z" className="fill-paint-cream" />
            <path d="M46 82h20v38H46Z" className="fill-brand-700" />
            <circle cx="62" cy="102" r="1.6" className="fill-paint-glow" />
            <Windows
                x={22}
                y={70}
                cols={1}
                rows={1}
                lit={() => true}
                delay={delay}
            />
            <Windows
                x={74}
                y={70}
                cols={1}
                rows={1}
                lit={() => false}
                delay={delay}
            />
        </>
    ),
    flat: (delay) => (
        <>
            <path d="M38 6h22v18H38Z" className="fill-paint-sky-deep" />
            <path d="M4 22h102v208H4Z" className="fill-paint-sky" />
            <path d="M0 18h110v8H0Z" className="fill-paint-cream" />
            <Windows
                x={16}
                y={40}
                cols={3}
                rows={5}
                w={18}
                h={18}
                gapX={12}
                gapY={14}
                lit={(i) => i % 3 !== 1 || i === 7}
                delay={delay}
            />
            {[62, 94, 126, 158, 190].map((y) => (
                <path
                    key={y}
                    d={`M12 ${y}h86v3H12Z`}
                    className="fill-paint-cream"
                />
            ))}
            <path d="M44 200h22v30H44Z" className="fill-navy-900" />
        </>
    ),
    tower: (delay) => (
        <>
            <path d="M46 0h4v22h-4Z" className="fill-paint-cream" />
            <path d="M8 20h80v260H8Z" className="fill-brand-600" />
            <path d="M4 18h88v8H4Z" className="fill-brand-300" />
            <Windows
                x={18}
                y={38}
                cols={3}
                rows={7}
                w={14}
                h={18}
                gapX={9}
                gapY={12}
                lit={(i) => i % 4 !== 2}
                delay={delay}
            />
            <path d="M38 252h20v28H38Z" className="fill-brand-900" />
        </>
    ),
    mess: (delay) => (
        <>
            <path d="M6 14h118v166H6Z" className="fill-paint-rose" />
            <path d="M0 10h130v8H0Z" className="fill-paint-rose-deep" />
            <Windows
                x={18}
                y={30}
                cols={4}
                rows={4}
                w={14}
                h={16}
                gapX={13}
                gapY={14}
                lit={(i) => i % 5 !== 3}
                delay={delay}
            />
            {/* Washing on the roof line: someone lives here. */}
            <path
                d="M10 6h110"
                className="stroke-paint-cream"
                strokeWidth="1.5"
            />
            <path d="M24 6h10v10H24Z" className="fill-paint-glow" />
            <path d="M42 6h8v12h-8Z" className="fill-paint-cream" />
            <path d="M84 6h12v9H84Z" className="fill-brand-300" />
            <path d="M54 150h22v30H54Z" className="fill-navy-900" />
        </>
    ),
    shop: (delay) => (
        <>
            <path d="M8 24h124v106H8Z" className="fill-paint-cream" />
            <path d="M18 8h104v24H18Z" className="fill-paint-brick-deep" />
            {[26, 40, 54, 68, 82, 96].map((x) => (
                <path
                    key={x}
                    d={`M${x} 17h9v6h-9Z`}
                    className="fill-paint-glow"
                />
            ))}
            {[0, 1, 2, 3, 4, 5, 6].map((i) => (
                <path
                    key={i}
                    d={`M${4 + i * 19} 44h19v16a9.5 9.5 0 0 1-19 0Z`}
                    className={
                        i % 2 === 0 ? 'fill-paint-brick' : 'fill-surface'
                    }
                />
            ))}
            <Windows
                x={18}
                y={76}
                cols={1}
                rows={1}
                w={58}
                h={42}
                lit={() => true}
                delay={delay}
            />
            <path
                d="M24 118v-14h12v14Zm18 0V98h10v20Zm16 0v-10h12v10Z"
                className="fill-paint-brick-deep"
            />
            <path d="M88 76h32v54H88Z" className="fill-brand-700" />
            <circle cx="94" cy="104" r="2" className="fill-paint-glow" />
        </>
    ),
    office: (delay) => (
        <>
            <path d="M10 12h100v238H10Z" className="fill-paint-sky-deep" />
            <path d="M4 8h112v8H4Z" className="fill-paint-sand" />
            <Windows
                x={18}
                y={28}
                cols={4}
                rows={7}
                w={18}
                h={18}
                gapX={4}
                gapY={8}
                lit={(i) => i % 3 !== 0}
                delay={delay}
            />
            <path d="M40 216h40v34H40Z" className="fill-paint-cream" />
            <path
                d="M60 216v34"
                className="stroke-paint-sky-deep"
                strokeWidth="3"
            />
        </>
    ),
    warehouse: (delay) => (
        <>
            <path
                d="M4 52 34 28v24l30-24v24l30-24v24l30-24v24l52-4v82H4Z"
                className="fill-paint-sand"
            />
            <path d="M148 4h16v48h-16Z" className="fill-paint-brick-deep" />
            <Windows
                x={16}
                y={64}
                cols={4}
                rows={1}
                w={16}
                h={12}
                gapX={8}
                lit={(i) => i !== 2}
                delay={delay}
            />
            <path d="M116 72h48v58h-48Z" className="fill-paint-wood" />
            {[82, 92, 102, 112, 122].map((y) => (
                <path
                    key={y}
                    d={`M116 ${y}h48`}
                    className="stroke-paint-sand"
                    strokeWidth="1.5"
                />
            ))}
            <path d="M20 106h26v24H20Z" className="fill-paint-brick" />
            <path d="M50 114h18v16H50Z" className="fill-brand-600" />
        </>
    ),
};

/** Width of a building in drawing units, to keep them in proportion side by side. */
export const buildingWidth = (kind: BuildingKind): number => SIZE[kind][0];

/** One painted building that stands on the bottom edge of its box. */
export function Building({
    kind,
    delay = 0,
    glow,
    className,
}: {
    kind: BuildingKind;
    /** When it rises (ms); its windows light up afterwards. */
    delay?: number;
    /** Share of windows with a light on (0 to 1). Left out, they light up by themselves. */
    glow?: number;
    className?: string;
}) {
    const [width, height] = SIZE[kind];

    return (
        <svg
            viewBox={`0 0 ${width} ${height}`}
            aria-hidden="true"
            className={cn(
                'house block w-full',
                glow !== undefined && 'has-glow',
                className,
            )}
            style={
                glow === undefined
                    ? undefined
                    : ({ '--glow': glow } as CSSProperties)
            }
        >
            {DRAWING[kind](delay)}
        </svg>
    );
}
