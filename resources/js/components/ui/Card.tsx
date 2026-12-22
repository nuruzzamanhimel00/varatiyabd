import type { ComponentProps, ElementType } from 'react';
import { cn } from '@/lib/utils';

export type CardProps = ComponentProps<'div'> & {
    /** Semantic element, e.g. "article" for list items or "section" with a heading. */
    as?: 'div' | 'section' | 'article' | 'li' | 'aside';
    /** Adds hover elevation for cards that are fully clickable (wrap in a link). */
    interactive?: boolean;
};

/**
 * Surface container: white, 1px line border, `rounded-card`, `shadow-card`.
 * One level only: do not nest cards inside cards.
 */
export function Card({
    as: Component = 'div',
    interactive,
    className,
    ...props
}: CardProps) {
    const Element = Component as ElementType;

    return (
        <Element
            className={cn(
                'rounded-card border border-line bg-surface shadow-card',
                interactive &&
                    'transition-shadow duration-150 hover:shadow-raised',
                className,
            )}
            {...props}
        />
    );
}

export function CardHeader({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn('border-b border-line px-5 py-4', className)}
            {...props}
        />
    );
}

export type CardTitleProps = ComponentProps<'h2'> & {
    as?: 'h2' | 'h3' | 'h4';
};

export function CardTitle({
    as: Component = 'h2',
    className,
    ...props
}: CardTitleProps) {
    return (
        <Component
            className={cn('text-lg font-semibold text-ink', className)}
            {...props}
        />
    );
}

export function CardBody({ className, ...props }: ComponentProps<'div'>) {
    return <div className={cn('p-5', className)} {...props} />;
}

export function CardFooter({ className, ...props }: ComponentProps<'div'>) {
    return (
        <div
            className={cn(
                'flex flex-wrap items-center gap-3 border-t border-line px-5 py-4',
                className,
            )}
            {...props}
        />
    );
}
