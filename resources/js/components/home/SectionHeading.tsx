import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type SectionHeadingProps = {
    id: string;
    title: string;
    subtitle?: string;
    /** Right-hand link, e.g. "View all". */
    action?: ReactNode;
    className?: string;
};

export function SectionHeading({
    id,
    title,
    subtitle,
    action,
    className,
}: SectionHeadingProps) {
    return (
        <div
            className={cn(
                'flex flex-wrap items-end justify-between gap-x-6 gap-y-2',
                className,
            )}
        >
            <div className="max-w-2xl">
                <h2 id={id} className="text-2xl font-bold text-ink md:text-3xl">
                    {title}
                </h2>
                {subtitle ? (
                    <p className="mt-1.5 text-base text-ink-muted md:text-lg">
                        {subtitle}
                    </p>
                ) : null}
            </div>
            {action}
        </div>
    );
}
