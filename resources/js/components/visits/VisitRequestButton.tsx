import { usePage } from '@inertiajs/react';
import { CalendarClock } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { authNav } from '@/lib/nav';
import { index } from '@/routes/visits';
import { VisitRequestDialog } from './VisitRequestDialog';

export type VisitRequestButtonProps = {
    propertyId: number;
    propertyTitle: string;
    /**
     * False when the listing is not public or is the viewer's own: nothing
     * renders. The server enforces both rules again.
     */
    available?: boolean;
    className?: string;
};

/**
 * "Request a visit" for the property details page.
 *
 * - Guest: a "Log in to request a visit" link that returns to this page.
 * - Signed in and approved: a button that opens {@link VisitRequestDialog}.
 * Renders nothing when the listing is unavailable or the viewer's own, or
 * when the account is not approved yet (the listing page explains that).
 */
export function VisitRequestButton({
    propertyId,
    propertyTitle,
    available = true,
    className,
}: VisitRequestButtonProps) {
    const t = useT();
    const { user, isGuest } = useAuth();
    const { url } = usePage();
    const [open, setOpen] = useState(false);

    if (!available || (!isGuest && user?.status !== 'approved')) {
        return null;
    }

    if (isGuest) {
        return (
            <div className={className}>
                <ButtonLink
                    href={`${authNav.login}?redirect=${encodeURIComponent(url)}`}
                    variant="outline"
                    fullWidth
                >
                    {t('visits.button.loginPrompt')}
                </ButtonLink>
            </div>
        );
    }

    return (
        <div className={className}>
            <Button
                variant="outline"
                fullWidth
                leadingIcon={
                    <CalendarClock aria-hidden="true" className="size-5" />
                }
                onClick={() => setOpen(true)}
            >
                {t('visits.button.open')}
            </Button>
            <p className="mt-1.5 text-sm text-ink-muted">
                {t('visits.button.hint')}
            </p>
            <VisitRequestDialog
                propertyId={propertyId}
                propertyTitle={propertyTitle}
                open={open}
                onClose={() => setOpen(false)}
                myVisitsUrl={index.url({ query: { tab: 'sent' } })}
            />
        </div>
    );
}
