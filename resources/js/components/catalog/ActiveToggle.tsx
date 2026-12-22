import { useState } from 'react';
import { Badge, Button, ConfirmDialog } from '@/components/ui';
import { useT } from '@/hooks/useT';

export type ActiveToggleProps = {
    active: boolean;
    /** Name of the row, shown in the confirmation. */
    name: string;
    onChange: (next: boolean) => void;
    pending?: boolean;
};

/**
 * Status badge plus an activate / deactivate button. Deactivating asks for
 * confirmation first (it hides the item from public forms); activating is
 * immediate.
 */
export function ActiveToggle({
    active,
    name,
    onChange,
    pending = false,
}: ActiveToggleProps) {
    const t = useT();
    const [confirming, setConfirming] = useState(false);

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Badge tone={active ? 'success' : 'neutral'}>
                {active
                    ? t('catalog.common.active')
                    : t('catalog.common.inactive')}
            </Badge>
            <Button
                variant="ghost"
                size="sm"
                disabled={pending}
                aria-label={t(
                    active
                        ? 'catalog.common.deactivateNamed'
                        : 'catalog.common.activateNamed',
                    { name },
                )}
                onClick={() => (active ? setConfirming(true) : onChange(true))}
            >
                {active
                    ? t('catalog.common.deactivate')
                    : t('catalog.common.activate')}
            </Button>
            <ConfirmDialog
                open={confirming}
                onClose={() => setConfirming(false)}
                onConfirm={() => {
                    setConfirming(false);
                    onChange(false);
                }}
                title={t('catalog.common.deactivateTitle', { name })}
                description={t('catalog.common.deactivateBody')}
                confirmLabel={t('catalog.common.deactivate')}
                destructive
            />
        </div>
    );
}
