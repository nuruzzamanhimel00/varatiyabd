import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { Person } from './People';
import { Street } from './Street';
import type { BuildingKind } from './Building';

const after = (ms: number) => ({ animationDelay: `${ms}ms` });
/** SVG groups turn around their own box, not the corner of the drawing. */
const boxed = 'transform-fill';

function Frame({ children }: { children: ReactNode }) {
    return (
        <svg
            viewBox="0 0 320 170"
            aria-hidden="true"
            className="block size-full"
            preserveAspectRatio="xMidYMax meet"
        >
            {children}
        </svg>
    );
}

/** A family in front of their house. */
function HomeScene() {
    return (
        <Frame>
            <g className={cn(boxed, 'animate-rise')}>
                <path
                    d="M60 78 160 14l100 64Z"
                    className="fill-paint-brick-deep"
                />
                <path d="M214 24h20v42h-20Z" className="fill-paint-wood" />
                <path d="M78 76h164v94H78Z" className="fill-paint-cream" />
                <path d="M140 104h40v66h-40Z" className="fill-brand-700" />
                <circle cx="172" cy="140" r="2.5" className="fill-paint-glow" />
                {[96, 196].map((x, i) => (
                    <g key={x}>
                        <path
                            d={`M${x} 96h30v28h-30Z`}
                            className="fill-navy-900"
                        />
                        <path
                            d={`M${x} 96h30v28h-30Z`}
                            className="animate-light fill-paint-glow"
                            style={after(700 + i * 250)}
                        />
                        <path
                            d={`M${x + 15} 96v28M${x} 110h30`}
                            className="stroke-paint-wood"
                            strokeWidth="2"
                        />
                    </g>
                ))}
            </g>
            <g className={cn(boxed, 'animate-pop')} style={after(600)}>
                <Person
                    x={62}
                    y={168}
                    scale={0.72}
                    top="fill-paint-sky"
                    hands={[
                        [-20, 34],
                        [24, -6],
                    ]}
                />
            </g>
            <g className={cn(boxed, 'animate-pop')} style={after(750)}>
                <Person
                    x={262}
                    y={168}
                    scale={0.7}
                    hair="scarf"
                    skin="#d9a27a"
                    top="fill-paint-rose-deep"
                    bottom="fill-paint-cream"
                />
            </g>
            <g className={cn(boxed, 'animate-pop')} style={after(900)}>
                <Person
                    x={290}
                    y={168}
                    scale={0.48}
                    hair="long"
                    skin="#d9a27a"
                    top="fill-accent-500"
                />
            </g>
        </Frame>
    );
}

/** From a pin on the map, along the road, to the key of the house. */
function PathScene() {
    const stops: [number, number][] = [
        [44, 132],
        [122, 92],
        [204, 122],
    ];

    return (
        <Frame>
            <path
                d="M44 146C90 146 84 106 122 106s40 32 82 30 40-46 70-46"
                fill="none"
                className="stroke-brand-700"
                strokeWidth="16"
                strokeLinecap="round"
            />
            <path
                d="M44 146C90 146 84 106 122 106s40 32 82 30 40-46 70-46"
                fill="none"
                className="stroke-paint-cream"
                strokeWidth="2.5"
                strokeDasharray="9 9"
                strokeLinecap="round"
            />
            {stops.map(([x, y], i) => (
                <g
                    key={x}
                    className={cn(boxed, 'animate-drop')}
                    style={after(250 + i * 350)}
                >
                    <path
                        d={`M${x} ${y + 14}c-20-24-24-32-24-42a24 24 0 0 1 48 0c0 10-4 18-24 42Z`}
                        className={
                            [
                                'fill-paint-brick',
                                'fill-accent-500',
                                'fill-paint-sky',
                            ][i]
                        }
                    />
                    <circle cx={x} cy={y - 28} r="9" className="fill-surface" />
                </g>
            ))}
            <g
                className={cn(boxed, 'animate-rise')}
                style={after(1300)}
                transform="translate(0 0)"
            >
                <path
                    d="M236 52 276 22l40 30Z"
                    className="fill-paint-brick-deep"
                />
                <path d="M244 50h64v46h-64Z" className="fill-paint-cream" />
                <path d="M266 64h20v32h-20Z" className="fill-brand-600" />
            </g>
        </Frame>
    );
}

/** A shield in front of the street, with a tick that lands last. */
function ShieldScene() {
    return (
        <Frame>
            <g className={cn(boxed, 'animate-rise')}>
                <path d="M30 70h54v100H30Z" className="fill-paint-sky" />
                <path d="M236 54h60v116h-60Z" className="fill-paint-rose" />
                <path d="M84 96h40v74H84Z" className="fill-paint-cream" />
                <path d="M200 100h36v70h-36Z" className="fill-paint-sand" />
            </g>
            <g className={cn(boxed, 'animate-pop')} style={after(450)}>
                <path
                    d="M160 14c20 14 40 18 60 18 0 66-14 104-60 130-46-26-60-64-60-130 20 0 40-4 60-18Z"
                    className="fill-surface"
                />
                <path
                    d="M160 26c17 11 34 15 50 16-1 56-14 88-50 110-36-22-49-54-50-110 16-1 33-5 50-16Z"
                    className="fill-brand-600"
                />
            </g>
            <path
                d="m134 90 19 20 34-42"
                fill="none"
                className={cn(boxed, 'animate-pop stroke-surface')}
                style={after(1000)}
                strokeWidth="13"
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </Frame>
    );
}

/** Two neighbours talking: a question, then an answer. */
function TalkScene() {
    return (
        <Frame>
            <Person
                x={66}
                y={168}
                scale={0.88}
                top="fill-paint-brick"
                hands={[
                    [-20, 34],
                    [30, 6],
                ]}
            />
            <Person
                x={256}
                y={168}
                scale={0.88}
                hair="scarf"
                skin="#d9a27a"
                top="fill-paint-sky-deep"
                bottom="fill-paint-cream"
                hands={[
                    [-30, 6],
                    [20, 34],
                ]}
            />
            <g className={cn(boxed, 'animate-pop')} style={after(350)}>
                <path
                    d="M96 22h76q8 0 8 8v34q0 8-8 8h-54l-18 16v-16h-4q-8 0-8-8V30q0-8 8-8Z"
                    className="fill-surface"
                />
                <path
                    d="M124 40q0-9 10-9t10 8c0 7-10 7-10 14"
                    fill="none"
                    className="stroke-paint-brick"
                    strokeWidth="5"
                    strokeLinecap="round"
                />
                <circle cx="134" cy="63" r="3.4" className="fill-paint-brick" />
            </g>
            <g className={cn(boxed, 'animate-pop')} style={after(1100)}>
                <path
                    d="M154 82h66q8 0 8 8v30q0 8-8 8h-1v14l-16-14h-49q-8 0-8-8V90q0-8 8-8Z"
                    className="fill-accent-500"
                />
                <path
                    d="M162 98h50M162 111h32"
                    className="stroke-ink"
                    strokeWidth="5"
                    strokeLinecap="round"
                />
            </g>
        </Frame>
    );
}

/** A letter that slides into its envelope. */
function LetterScene() {
    return (
        <Frame>
            <path d="M84 74 160 20l76 54v80H84Z" className="fill-paint-sand" />
            <g className={cn(boxed, 'animate-drop')} style={after(300)}>
                <path d="M104 30h112v100H104Z" className="fill-surface" />
                <path
                    d="M118 50h60M118 64h84M118 78h72"
                    className="stroke-brand-600"
                    strokeWidth="5"
                    strokeLinecap="round"
                />
            </g>
            <path d="M84 74l76 50 76-50v88H84Z" className="fill-paint-cream" />
            <path
                d="m84 162 62-50m90 50-62-50"
                className="stroke-paint-sand"
                strokeWidth="3"
            />
            <g className={cn(boxed, 'animate-pop')} style={after(950)}>
                <circle
                    cx="160"
                    cy="124"
                    r="15"
                    className="fill-paint-brick-deep"
                />
                <path
                    d="m152 126 8-8 8 8v7h-16Z"
                    className="fill-paint-cream"
                />
            </g>
        </Frame>
    );
}

/** The front door opens on a lit room; the key waits beside it. */
function DoorScene() {
    return (
        <div
            aria-hidden="true"
            className="flex h-full items-end justify-center"
        >
            <div className="relative aspect-[5/8] h-full rounded-t-control bg-paint-wood px-[3%] pt-[3%]">
                <div className="relative size-full overflow-hidden bg-paint-glow">
                    <svg
                        viewBox="0 0 100 160"
                        className="absolute inset-0 size-full"
                    >
                        <path
                            d="M0 128h100v32H0Z"
                            className="fill-paint-sand"
                        />
                        <path
                            d="M52 0v18"
                            className="stroke-paint-wood"
                            strokeWidth="1.5"
                        />
                        <path
                            d="M38 32q14-26 28 0Z"
                            className="fill-paint-brick"
                        />
                        <path
                            d="M34 100h56v24H34Zm-6 8h10v24H28Zm58 0h10v24H86Z"
                            className="fill-brand-600"
                        />
                        <path d="M56 52h28v22H56Z" className="fill-paint-sky" />
                    </svg>
                </div>
                <div className="absolute inset-[3%] bottom-0 origin-left animate-door bg-brand-600">
                    <span className="absolute inset-x-[14%] top-[8%] h-[32%] rounded-sm border-2 border-brand-800" />
                    <span className="absolute inset-x-[14%] bottom-[10%] h-[38%] rounded-sm border-2 border-brand-800" />
                    <span className="absolute top-1/2 right-[7%] size-[9%] rounded-pill bg-accent-500" />
                </div>
            </div>
        </div>
    );
}

/** An empty plot with a fence: nothing here (yet). */
export function PlotScene({ className }: { className?: string }) {
    return (
        <svg
            viewBox="0 0 240 130"
            aria-hidden="true"
            className={cn('block w-full', className)}
        >
            <path d="M0 118h240v12H0Z" className="fill-brand-200" />
            <path
                d="M14 86h212v6H14Zm0 16h212v6H14Z"
                className="fill-paint-sand"
            />
            {[20, 50, 80, 110, 140, 170, 200].map((x) => (
                <path
                    key={x}
                    d={`M${x} 82l7-9 7 9v36h-14Z`}
                    className="fill-paint-cream stroke-paint-sand"
                    strokeWidth="1.5"
                />
            ))}
            <path d="M112 8h6v110h-6Z" className="fill-paint-wood" />
            <path d="M86 12h74v6H86Z" className="fill-paint-wood" />
            <g className="origin-[125px_18px] animate-swing">
                <path
                    d="M102 18v10m46-10v10"
                    className="stroke-paint-wood"
                    strokeWidth="2"
                />
                <rect
                    x="94"
                    y="28"
                    width="62"
                    height="34"
                    rx="4"
                    className="fill-accent-500 stroke-paint-wood"
                    strokeWidth="2.5"
                />
                <path
                    d="M118 41q0-6 7-6t7 5.5c0 5-7 5-7 9.5"
                    fill="none"
                    className="stroke-ink"
                    strokeWidth="3"
                    strokeLinecap="round"
                />
                <circle cx="125" cy="56" r="2" className="fill-ink" />
            </g>
        </svg>
    );
}

const SCENES: Record<string, () => ReactNode> = {
    home: HomeScene,
    path: PathScene,
    shield: ShieldScene,
    talk: TalkScene,
    letter: LetterScene,
    door: DoorScene,
};

/** The drawing with this name (`PageBanners::ART`); unknown names give the street. */
export function Scene({ art, lead }: { art: string; lead?: BuildingKind }) {
    const Drawing = SCENES[art];

    return Drawing ? <Drawing /> : <Street lead={lead} className="h-full" />;
}
