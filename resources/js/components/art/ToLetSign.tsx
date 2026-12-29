import { useState } from 'react';
import { cn } from '@/lib/utils';

/** The "to let" board on two chains. It swings to rest, and again when pointed at or tapped. */
export function ToLetSign({
    text,
    delay = 0,
    className,
}: {
    text: string;
    /** When the first swing starts (ms). */
    delay?: number;
    className?: string;
}) {
    const [swings, setSwings] = useState(0);

    return (
        <span
            className={cn('inline-block', className)}
            onPointerEnter={() => setSwings((count) => count + 1)}
        >
            <span
                key={swings}
                className="block origin-top animate-swing"
                style={{ animationDelay: swings === 0 ? `${delay}ms` : '0ms' }}
            >
                <span
                    aria-hidden="true"
                    className="mx-auto flex h-5 w-2/3 justify-between"
                >
                    <span className="w-0.5 bg-paint-sand" />
                    <span className="w-0.5 bg-paint-sand" />
                </span>
                <span className="block rounded-control border-2 border-paint-wood bg-accent-500 px-3 py-1 text-center text-base leading-snug font-bold whitespace-nowrap text-ink shadow-raised">
                    {text}
                </span>
            </span>
        </span>
    );
}
