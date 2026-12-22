import { Check, Share2 } from 'lucide-react';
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
    const [message, setMessage] = useState<string | null>(null);

    const share = async () => {
        try {
            if (typeof navigator.share === 'function') {
                await navigator.share({ title, url });

                return;
            }

            await navigator.clipboard.writeText(url);
            setMessage(t('discovery.share.copied'));
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return;
            }

            setMessage(t('discovery.share.failed'));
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
                    <span className="inline-flex items-center gap-1">
                        <Check
                            aria-hidden="true"
                            className="size-4 text-brand-600"
                        />
                        {message}
                    </span>
                ) : null}
            </span>
        </div>
    );
}
