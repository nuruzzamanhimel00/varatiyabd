import { Footprints } from 'lucide-react';
import { useT } from '@/hooks/useT';
import { tour } from '@/hooks/useTour';
import { cn } from '@/lib/utils';

/** Starts the tour again, whenever the visitor wants. */
export function TourRestartLink({
    className,
    onOpen,
}: {
    className?: string;
    /** Runs first, e.g. to close the menu the link is in. */
    onOpen?: () => void;
}) {
    const t = useT();

    return (
        <button
            type="button"
            onClick={(event) => {
                onOpen?.();
                tour.open(event.currentTarget);
            }}
            className={cn(
                'inline-flex min-h-11 items-center gap-2 underline-offset-4 hover:underline',
                className,
            )}
        >
            <Footprints aria-hidden="true" className="size-5 shrink-0" />
            {t('tour.restart')}
        </button>
    );
}
