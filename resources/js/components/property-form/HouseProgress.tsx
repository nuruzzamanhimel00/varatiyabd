import { cn } from '@/lib/utils';

/** Walls of the storeys from the ground up. */
const FLOORS = [
    'fill-paint-sky',
    'fill-paint-cream',
    'fill-paint-rose',
    'fill-paint-sand',
    'fill-paint-sky',
];

/**
 * A house that grows with the form: the ground is there from the start, every further step
 * adds a storey and the last one the roof. Decorative; the step list says the same in words.
 */
export function HouseProgress({
    step,
    className,
}: {
    /** Index of the current step, from 0. */
    step: number;
    className?: string;
}) {
    return (
        <svg
            viewBox="0 -20 120 160"
            aria-hidden="true"
            className={cn('block overflow-visible', className)}
        >
            <path d="M0 132h120v8H0Z" className="fill-paint-sand" />
            <path
                d="M22 132V18M98 132V18"
                className="stroke-line"
                strokeWidth="2"
                strokeDasharray="4 5"
            />
            {FLOORS.slice(0, step).map((wall, index) => (
                <g key={index} className="animate-drop">
                    <path
                        d={`M24 ${110 - index * 22}h72v22H24Z`}
                        className={wall}
                    />
                    <path
                        d={`M20 ${109 - index * 22}h80v3H20Z`}
                        className="fill-paint-wood"
                    />
                    {index === 0 ? (
                        <path
                            d="M52 115h16v17H52Z"
                            className="fill-brand-700"
                        />
                    ) : (
                        <path
                            d={`M52 ${117 - index * 22}h16v10H52Z`}
                            className="fill-navy-900"
                        />
                    )}
                    <path
                        d={`M32 ${117 - index * 22}h12v10H32Zm44 0h12v10H76Z`}
                        className={
                            index === step - 1
                                ? 'animate-light fill-paint-glow'
                                : 'fill-paint-glow'
                        }
                        style={{ animationDelay: '500ms' }}
                    />
                </g>
            ))}
            {step > FLOORS.length ? (
                <path
                    d="M14 22 60-14l46 36Z"
                    className="animate-drop fill-paint-brick-deep"
                />
            ) : null}
        </svg>
    );
}
