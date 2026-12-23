import { BadgeCheck, Mail, Phone, ShieldQuestion } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui';
import type { BadgeTone } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { VerificationLevel } from '@/types/seller';

const LEVELS: Record<VerificationLevel, { tone: BadgeTone; icon: ReactNode }> =
    {
        unverified: { tone: 'neutral', icon: <ShieldQuestion /> },
        email_verified: { tone: 'info', icon: <Mail /> },
        phone_verified: { tone: 'info', icon: <Phone /> },
        admin_verified: { tone: 'brand', icon: <BadgeCheck /> },
    };

export type SellerVerificationBadgeProps = {
    level: VerificationLevel;
    /** Also print the honest one-line explanation under the badge. */
    explain?: boolean;
    className?: string;
};

/**
 * The single highest verification status of a seller. The explanation says
 * what the badge does NOT prove (property ownership), per SRS 15; it is real
 * text, not only a tooltip, so touch and screen reader users get it too.
 */
export function SellerVerificationBadge({
    level,
    explain = false,
    className,
}: SellerVerificationBadgeProps) {
    const t = useT();
    const { tone, icon } = LEVELS[level];

    return (
        <div className={cn('space-y-1.5', className)}>
            <Badge
                tone={tone}
                icon={icon}
                title={
                    explain
                        ? undefined
                        : t(`sellers.verification.${level}.explain`)
                }
            >
                {t(`sellers.verification.${level}`)}
            </Badge>
            {explain ? (
                <p className="max-w-prose text-sm leading-6 text-ink-muted">
                    {t(`sellers.verification.${level}.explain`)}
                </p>
            ) : null}
        </div>
    );
}
