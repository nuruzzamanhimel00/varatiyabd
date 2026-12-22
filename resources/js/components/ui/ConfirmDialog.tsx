import type { ReactNode } from 'react';
import { useT } from '@/hooks/useT';
import { Button } from './Button';
import { Dialog } from './Dialog';

export type ConfirmDialogProps = {
    open: boolean;
    onClose: () => void;
    onConfirm: () => void;
    /** Name the object being acted on, e.g. `"<title>" মুছে ফেলবেন?`. */
    title: ReactNode;
    description?: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    /** Destructive confirms use the danger button and focus Cancel first. */
    destructive?: boolean;
    loading?: boolean;
};

/**
 * Confirmation built on Dialog. Destructive actions are never immediate:
 * Cancel is focused by default (`data-autofocus`), the danger button is second.
 * While `loading` the dialog cannot be dismissed.
 */
export function ConfirmDialog({
    open,
    onClose,
    onConfirm,
    title,
    description,
    confirmLabel,
    cancelLabel,
    destructive = false,
    loading = false,
}: ConfirmDialogProps) {
    const t = useT();

    return (
        <Dialog
            open={open}
            onClose={onClose}
            title={title}
            description={description}
            size="sm"
            dismissible={!loading}
            footer={
                <>
                    <Button
                        variant="outline"
                        onClick={onClose}
                        aria-disabled={loading || undefined}
                        data-autofocus
                    >
                        {cancelLabel ?? t('common.cancel')}
                    </Button>
                    <Button
                        variant={destructive ? 'danger' : 'primary'}
                        onClick={onConfirm}
                        loading={loading}
                    >
                        {confirmLabel ?? t('common.confirm')}
                    </Button>
                </>
            }
        />
    );
}
