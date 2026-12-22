import { ArrowDown, ArrowUp } from 'lucide-react';
import { Button } from '@/components/ui';
import { useT } from '@/hooks/useT';

export type ReorderButtonsProps = {
    /** Name of the row, used in the accessible labels. */
    name: string;
    onMove: (direction: 'up' | 'down') => void;
    disableUp?: boolean;
    disableDown?: boolean;
    pending?: boolean;
};

/** Up/down reorder pair (44px targets) with labels that name the row. */
export function ReorderButtons({
    name,
    onMove,
    disableUp = false,
    disableDown = false,
    pending = false,
}: ReorderButtonsProps) {
    const t = useT();

    return (
        <div className="flex gap-1">
            <Button
                variant="ghost"
                size="icon"
                aria-label={t('catalog.common.moveUp', { name })}
                disabled={disableUp || pending}
                onClick={() => onMove('up')}
            >
                <ArrowUp aria-hidden="true" className="size-5" />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                aria-label={t('catalog.common.moveDown', { name })}
                disabled={disableDown || pending}
                onClick={() => onMove('down')}
            >
                <ArrowDown aria-hidden="true" className="size-5" />
            </Button>
        </div>
    );
}
