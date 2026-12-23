import { useConsent } from '@/hooks/useConsent';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

/**
 * Footer button that reopens the consent banner. Renders nothing while there
 * is nothing to consent to (consent not required, or no ads active).
 */
export function CookieSettingsLink({ className }: { className?: string }) {
    const t = useT();
    const { applicable, openSettings } = useConsent();

    if (!applicable) {
        return null;
    }

    return (
        <button
            type="button"
            onClick={(event) => openSettings(event.currentTarget)}
            className={cn(
                'inline-flex min-h-11 items-center text-sm text-slate-300 underline-offset-4 hover:text-white hover:underline focus-visible:outline-white',
                className,
            )}
        >
            {t('consent.settings')}
        </button>
    );
}
