import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { RoomSpot } from '@/types/home';

/** Where the button of each thing sits, in percent of the drawing. */
export const ROOM_SPOTS: Record<RoomSpot, { left: number; top: number }> = {
    lock: { left: 18, top: 55 },
    power: { left: 38, top: 13 },
    window: { left: 45, top: 40 },
    wall: { left: 84, top: 13 },
    water: { left: 72, top: 68 },
    stove: { left: 90, top: 68 },
    papers: { left: 33, top: 71 },
};

/** A part that has an "unchecked" and a "checked" pose. */
function Part({
    on,
    off,
    className,
    children,
}: {
    on: boolean;
    /** Classes of the unchecked pose. */
    off: string;
    className?: string;
    children: ReactNode;
}) {
    return <g className={cn('room-part', className, !on && off)}>{children}</g>;
}

/**
 * An empty flat seen from the front. Checking a thing sets it going: the door opens, the lamp
 * comes on, the curtains part, the tap runs, the ring lights, the damp shows, the paper is signed.
 */
export function Room({ done }: { done: ReadonlySet<string> }) {
    return (
        <svg viewBox="0 0 480 340" aria-hidden="true" className="block w-full">
            <path d="M0 0h480v262H0Z" className="fill-paint-cream" />
            <path d="M0 262h480v78H0Z" className="fill-paint-sand" />
            <path
                d="M0 288h480M0 314h480M90 262v26M250 262v26M400 262v26M160 288v26M330 288v26M60 314v26M230 314v26M420 314v26"
                className="stroke-paint-wood/30"
                strokeWidth="2"
            />
            <path d="M0 254h480v10H0Z" className="fill-surface" />

            {/* Lamplight on the wall, behind everything else. */}
            <Part on={done.has('power')} off="opacity-0">
                <path
                    d="M124 62h36l52 200H72Z"
                    className="fill-paint-glow/35"
                />
            </Part>

            {/* Door: the hall behind it shows once it is open. */}
            <path d="M30 78h88v184H30Z" className="fill-paint-wood" />
            <path d="M38 86h72v176H38Z" className="fill-navy-900" />
            <path d="M52 262l14-60h30l14 60Z" className="fill-paint-glow/70" />
            <Part
                on={!done.has('lock')}
                off="scale-x-[.35]"
                className="origin-left"
            >
                <path d="M38 86h72v176H38Z" className="fill-brand-700" />
                <path
                    d="M48 98h52v62H48Zm0 74h52v78H48Z"
                    className="fill-brand-800"
                />
                <circle cx="101" cy="186" r="5" className="fill-paint-glow" />
            </Part>

            {/* Window with curtains. */}
            <path d="M166 84h100v110H166Z" className="fill-surface" />
            <path d="M174 92h84v94h-84Z" className="fill-paint-sky" />
            <Part
                on={done.has('window')}
                off="translate-y-10 opacity-0"
                className="origin-center"
            >
                <circle cx="236" cy="116" r="13" className="fill-paint-glow" />
            </Part>
            <path
                d="M174 186v-30h22v-18h20v28h18v-14h24v34Z"
                className="fill-paint-sky-deep"
            />
            <path
                d="M216 92v94M174 138h84"
                className="stroke-surface"
                strokeWidth="4"
            />
            <Part
                on={!done.has('window')}
                off="scale-x-[.24]"
                className="origin-left"
            >
                <path d="M160 82h57v122h-57Z" className="fill-paint-rose" />
                <path
                    d="M174 82v122M190 82v122M205 82v122"
                    className="stroke-paint-rose-deep"
                    strokeWidth="2"
                />
            </Part>
            <Part
                on={!done.has('window')}
                off="scale-x-[.24]"
                className="origin-right"
            >
                <path d="M216 82h57v122h-57Z" className="fill-paint-rose" />
                <path
                    d="M229 82v122M244 82v122M259 82v122"
                    className="stroke-paint-rose-deep"
                    strokeWidth="2"
                />
            </Part>
            <path d="M154 78h124v7H154Z" className="fill-paint-wood" />

            {/* Lamp. */}
            <path d="M142 0v38" className="stroke-ink" strokeWidth="2.5" />
            <path d="M122 62q2-26 20-26t20 26Z" className="fill-brand-800" />
            <circle
                cx="142"
                cy="64"
                r="8"
                className={cn(
                    'transition-colors duration-300',
                    done.has('power') ? 'fill-paint-glow' : 'fill-line-strong',
                )}
            />

            {/* Damp in the corner, easy to miss until you look. */}
            <Part
                on={done.has('wall')}
                off="scale-50 opacity-20"
                className="origin-top-right"
            >
                <path
                    d="M480 0v74q-14 6-22-8t-24-6-20-22-30-10 4-28Z"
                    className="fill-paint-sand"
                />
                <path
                    d="M480 0v48q-12 2-18-10t-20-6-18-14 2-18Z"
                    className="fill-paint-wood/45"
                />
            </Part>

            {/* Kitchen counter with sink, tap and stove. */}
            <path d="M306 182h174v12H306Z" className="fill-ink-subtle" />
            <path d="M312 194h168v68H312Z" className="fill-paint-sky-deep" />
            <path
                d="M368 194v68M424 194v68"
                className="stroke-paint-cream"
                strokeWidth="2"
            />
            <path
                d="M356 206h6M374 206h6M430 206h6"
                className="stroke-paint-cream"
                strokeWidth="4"
            />
            <path d="M320 182h62l-6 12h-50Z" className="fill-navy-900" />
            <path
                d="M340 182v-28q0-12 12-12t12 12v4"
                fill="none"
                className="stroke-ink-muted"
                strokeWidth="6"
                strokeLinecap="round"
            />
            <path
                d="M330 160h14"
                className="stroke-ink-muted"
                strokeWidth="5"
            />
            <Part on={done.has('water')} off="scale-y-0" className="origin-top">
                <path d="M361 160h6v24h-6Z" className="fill-paint-sky" />
            </Part>
            {done.has('water') ? (
                <circle
                    cx="364"
                    cy="164"
                    r="3.5"
                    className="animate-drip fill-surface"
                />
            ) : null}
            <path d="M400 174h66v8h-66Z" className="fill-navy-900" />
            <Part
                on={done.has('stove')}
                off="scale-y-0"
                className="origin-bottom"
            >
                <path
                    d="M414 174q-4-9 4-18 1 6 5 8 2-8 8-13 1 7 6 12 3-3 4-7 8 9 4 18Z"
                    className={cn(
                        'transform-fill fill-info-fg',
                        done.has('stove') && 'animate-flicker',
                    )}
                />
                <path
                    d="M423 174q-1-6 5-11 5 5 4 11Z"
                    className="fill-paint-glow"
                />
            </Part>

            {/* Table with the agreement. */}
            <path
                d="M142 256h128v9H142ZM152 265h8v52h-8Zm100 0h8v52h-8Z"
                className="fill-paint-wood"
            />
            <Part
                on={done.has('papers')}
                off="translate-y-1"
                className="origin-bottom"
            >
                <path
                    d="M182 212h50v44h-50Z"
                    className="fill-surface stroke-line-strong"
                    strokeWidth="1.5"
                />
                <path
                    d="M190 221h34M190 228h34M190 235h20"
                    className="stroke-line-strong"
                    strokeWidth="2.5"
                />
            </Part>
            <Part
                on={done.has('papers')}
                off="scale-0"
                className="origin-center"
            >
                <circle cx="222" cy="245" r="7" className="fill-danger-solid" />
                <path
                    d="M192 247q5-8 8 0t9-2"
                    fill="none"
                    className="stroke-brand-700"
                    strokeWidth="2.5"
                    strokeLinecap="round"
                />
            </Part>
        </svg>
    );
}
