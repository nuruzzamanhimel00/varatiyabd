import { Heart } from 'lucide-react';
import type { ComponentProps } from 'react';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

export type FavouriteButtonProps = Omit<
    ComponentProps<'button'>,
    'aria-label' | 'aria-pressed' | 'children'
> & {
    pressed: boolean;
    /** Property title, so the accessible name says WHICH property. */
    propertyTitle: string;
};

/**
 * Presentational heart toggle for PropertyCard's `actions` slot.
 * The accessible name is constant ("Favourite: <title>") and the state is
 * `aria-pressed`, so screen readers announce "pressed / not pressed".
 * Wiring (router.post / delete) belongs to the page using it.
 * States: default / hover / focus-visible / pressed (filled heart + red) / disabled.
 */
export function FavouriteButton({
    pressed,
    propertyTitle,
    className,
    ...props
}: FavouriteButtonProps) {
    const t = useT();

    return (
        <button
            type="button"
            aria-pressed={pressed}
            aria-label={`${t('property.favourite.label')}: ${propertyTitle}`}
            className={cn(
                'inline-flex size-11 items-center justify-center rounded-full bg-surface/95 text-ink-muted shadow-card transition-colors duration-150',
                'hover:bg-surface hover:text-danger-solid disabled:cursor-not-allowed disabled:opacity-60 aria-disabled:cursor-not-allowed aria-disabled:opacity-60',
                pressed && 'text-danger-solid',
                className,
            )}
            {...props}
        >
            <Heart
                aria-hidden="true"
                className={cn('size-5', pressed && 'fill-current')}
            />
        </button>
    );
}
