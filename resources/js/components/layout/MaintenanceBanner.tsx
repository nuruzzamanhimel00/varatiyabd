import { usePage } from '@inertiajs/react';
import { Wrench } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { show } from '@/routes/admin/settings';

/**
 * Warning strip for signed-in admins while maintenance mode is on: everyone
 * else is seeing the 503 page, so the admin must not forget it is active.
 * Renders nothing for other visitors (cosmetic; the 503 is enforced server-side).
 */
export function MaintenanceBanner() {
    const t = useT();
    const { hasRole } = useAuth();
    const { settings } = usePage().props;

    if (!hasRole('admin') || !settings.maintenance.enabled) {
        return null;
    }

    return (
        <div
            role="status"
            className="border-b border-warning-border bg-warning-bg px-4 py-2 text-warning-fg"
        >
            <p className="mx-auto flex max-w-page flex-wrap items-center justify-center gap-x-2 gap-y-0 text-center text-sm font-medium">
                <Wrench aria-hidden="true" className="size-4 shrink-0" />
                <span>{t('settings.maintenanceBanner.text')}</span>
                <AppLink
                    href={show.url('maintenance')}
                    className="inline-flex min-h-11 items-center font-semibold underline underline-offset-4"
                >
                    {t('settings.maintenanceBanner.manage')}
                </AppLink>
            </p>
        </div>
    );
}
