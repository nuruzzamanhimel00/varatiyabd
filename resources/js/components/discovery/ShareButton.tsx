import { Check, CircleAlert, Share2 } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui';
import { useT } from '@/hooks/useT';

export type ShareButtonProps = {
    title: string;
    url: string;
};

/**
 * Share via the native share sheet when the browser has one, otherwise copy
 * the link. The outcome is announced in a polite live region.
 */
export function ShareButton({ title, url }: ShareButtonProps) {
    const t = useT();
    const [message, setMessage] = useState<{
        text: string;
        failed: boolean;
    } | null>(null);

    const share = async () => {
        try {
            if (typeof navigator.share === 'function') {
                await navigator.share({ title, url });

                return;
            }

            await navigator.clipboard.writeText(url);
            setMessage({ text: t('discovery.share.copied'), failed: false });
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return;
            }

            setMessage({ text: t('discovery.share.failed'), failed: true });
        }

        window.setTimeout(() => setMessage(null), 4000);
    };

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button
                variant="outline"
                size="sm"
                leadingIcon={<Share2 aria-hidden="true" className="size-4" />}
                onClick={() => void share()}
            >
                {t('discovery.share.button')}
            </Button>
            <span
                role="status"
                aria-live="polite"
                className="text-sm text-ink-muted"
            >
                {message ? (
                    <span
                        className={
                            message.failed
                                ? 'inline-flex items-center gap-1 font-medium text-danger-fg'
                                : 'inline-flex items-center gap-1'
                        }
                    >
                        {message.failed ? (
                            <CircleAlert
                                aria-hidden="true"
                                className="size-4"
                            />
                        ) : (
                            <Check
                                aria-hidden="true"
                                className="size-4 text-brand-600"
                            />
                        )}
                        {message.text}
                    </span>
                ) : null}
            </span>
        </div>
    );
}
