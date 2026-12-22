import { Flag } from 'lucide-react';
import { useState } from 'react';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import { status } from '@/routes/account';
import type { ListingEngagementData } from '@/types/engagement';
import { ContactActions } from './ContactActions';
import { FavouriteToggle } from './FavouriteToggle';
import { ReportDialog } from './ReportDialog';

export type ListingEngagementProps = {
    propertyId: number;
    propertyTitle: string;
    engagement: ListingEngagementData;
    className?: string;
};

/**
 * Everything a visitor can DO with a listing on its details page: contact
 * the owner, save it, report it. The server decides what is possible
 * (`engagement` prop); this component only chooses what to show.
 *
 * - Guest: contact shows "Log in to contact" and the heart sends them to
 *   login and back. No report button (reporting needs an account).
 * - Signed in but not approved: an explanation instead of the actions.
 * - Owner: "this is your listing", no heart, no report.
 * - Rented listing: contact and report are closed with an explanation; a
 *   saved listing can still be removed from favourites.
 */
export function ListingEngagement({
    propertyId,
    propertyTitle,
    engagement,
    className,
}: ListingEngagementProps) {
    const t = useT();
    const { user, isGuest } = useAuth();
    const [reportOpen, setReportOpen] = useState(false);

    const approved = user?.status === 'approved';

    if (!isGuest && !approved) {
        return (
            <Alert
                tone="info"
                title={t('integration.listing.pendingTitle')}
                className={className}
            >
                <p>{t('integration.listing.pendingBody')}</p>
                <ButtonLink
                    href={status().url}
                    variant="outline"
                    size="sm"
                    className="mt-2"
                >
                    {t('integration.listing.pendingAction')}
                </ButtonLink>
            </Alert>
        );
    }

    if (!engagement.can_engage) {
        return (
            <div className={cn('space-y-3', className)}>
                <Alert
                    tone="warning"
                    title={t('integration.listing.unavailableTitle')}
                >
                    {t('integration.listing.unavailableBody')}
                </Alert>
                {engagement.favourited && !engagement.is_owner ? (
                    <div className="flex items-center justify-between gap-3">
                        <p className="text-sm text-ink-muted">
                            {t('integration.listing.savedStillNote')}
                        </p>
                        <FavouriteToggle
                            propertyId={propertyId}
                            propertyTitle={propertyTitle}
                            initialFavourited
                        />
                    </div>
                ) : null}
            </div>
        );
    }

    return (
        <div className={cn('space-y-4', className)}>
            <ContactActions
                propertyId={propertyId}
                isOwner={engagement.is_owner}
                contactTypes={engagement.contact_types}
            />

            {engagement.is_owner ? null : (
                <div className="flex items-center justify-between gap-3 border-t border-line pt-4">
                    <span className="text-base text-ink">
                        {t('integration.listing.saveLabel')}
                    </span>
                    <FavouriteToggle
                        propertyId={propertyId}
                        propertyTitle={propertyTitle}
                        initialFavourited={engagement.favourited}
                    />
                </div>
            )}

            {isGuest || engagement.is_owner ? null : (
                <>
                    <Button
                        variant="ghost"
                        size="sm"
                        fullWidth
                        leadingIcon={
                            <Flag aria-hidden="true" className="size-4" />
                        }
                        onClick={() => setReportOpen(true)}
                    >
                        {t('integration.listing.reportOpen')}
                    </Button>
                    <ReportDialog
                        propertyId={propertyId}
                        open={reportOpen}
                        onClose={() => setReportOpen(false)}
                    />
                </>
            )}
        </div>
    );
}
