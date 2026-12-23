import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { useConsent } from '@/hooks/useConsent';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { SeoData } from '@/types/discovery';
import type { AdDevice, AdPlacementConfig, SharedProps } from '@/types/shared';
import { loadAdSenseScript, pushAdUnit, useScriptState } from './adsense';

export type AdPlacement =
    | 'home_after_hero'
    | 'home_after_categories'
    | 'home_between_listings'
    | 'listing_in_results'
    | 'listing_sidebar'
    | 'details_after_description'
    | 'details_sidebar'
    | 'details_before_similar'
    | 'article_middle'
    | 'article_end';

type Props = {
    placement: AdPlacement;
    className?: string;
};

/** Vertical space reserved up front so a late ad never shifts the content. */
const RESERVED_HEIGHT: Record<AdPlacement, string> = {
    home_after_hero: 'min-h-[7rem]',
    home_after_categories: 'min-h-[7rem]',
    home_between_listings: 'min-h-[7rem]',
    listing_in_results: 'min-h-[7rem]',
    listing_sidebar: 'min-h-[15.5rem]',
    details_after_description: 'min-h-[7rem]',
    details_sidebar: 'min-h-[15.5rem]',
    details_before_similar: 'min-h-[7rem]',
    article_middle: 'min-h-[7rem]',
    article_end: 'min-h-[7rem]',
};

/** Device rules are CSS only, so the server and client markup always match. */
const DEVICE_CLASS: Record<AdDevice, string> = {
    all: '',
    desktop: 'hidden lg:block',
    mobile: 'lg:hidden',
};

type Placement = { config: AdPlacementConfig | null; publisherId: string };

/**
 * The placement's configuration while it may render here, otherwise `config`
 * is null. Ads need the shared `ads` prop, a configured and enabled placement,
 * an indexable public page (a `seo` prop without `noindex`), advertising
 * consent (while `privacy.consent_required` is on) and an ad script that has
 * not been blocked. Pending or declined consent renders nothing at all: no
 * placeholder, no script, no request to Google.
 */
export function useAdPlacement(placement: AdPlacement): Placement {
    const { props } = usePage<SharedProps & { seo?: SeoData }>();
    const scriptState = useScriptState();
    const { advertising } = useConsent();
    const { ads, seo } = props;

    const config = ads?.placements[placement] ?? null;
    const indexable = seo !== undefined && !seo.robots.includes('noindex');
    const allowed =
        indexable && advertising === 'granted' && scriptState !== 'failed';

    return {
        config: allowed ? config : null,
        publisherId: ads?.publisher_id ?? '',
    };
}

/**
 * One clearly labelled Google AdSense unit.
 *
 * Renders nothing unless ads are on, a publisher id and this placement's slot
 * id are configured, the placement is enabled, and the page is public and
 * indexable (pages without a `seo` prop, `noindex` pages such as rented
 * listings, auth, dashboard, admin and error pages never show ads).
 *
 * Policy notes: the "Advertisement" label is always shown above the unit, the
 * unit has no controls of its own, and `my-6` keeps it clear of buttons and
 * navigation. Callers must not place it inside or against primary actions. It
 * has no animation, so `prefers-reduced-motion` needs no special handling, and
 * it takes no focus.
 */
export function AdSlot({ placement, className }: Props) {
    const t = useT();
    const { url } = usePage();
    const { config, publisherId } = useAdPlacement(placement);
    const active = config !== null;
    const unitRef = useRef<HTMLModElement>(null);

    useEffect(() => {
        const unit = unitRef.current;

        if (!active || unit === null) {
            return;
        }

        loadAdSenseScript(publisherId, true);

        // A unit inside a hidden container (desktop-only rule, closed tab) has no
        // width, and AdSense refuses to fill it: wait until it is visible.
        if (unit.offsetWidth > 0 || typeof ResizeObserver === 'undefined') {
            pushAdUnit(unit);

            return;
        }

        const observer = new ResizeObserver(() => {
            if (unit.offsetWidth > 0) {
                observer.disconnect();
                pushAdUnit(unit);
            }
        });
        observer.observe(unit);

        return () => observer.disconnect();
    }, [active, publisherId, url, placement]);

    if (config === null) {
        return null;
    }

    return (
        <aside
            aria-label={t('ads.label')}
            data-ad-placement={placement}
            className={cn(
                'my-6 w-full',
                DEVICE_CLASS[config.device],
                'has-[ins[data-ad-status=unfilled]]:hidden',
                className,
            )}
        >
            <p className="mb-1 text-xs leading-5 text-ink-subtle">
                {t('ads.label')}
            </p>
            <div className={cn('w-full', RESERVED_HEIGHT[placement])}>
                {/* Keyed by URL: a new page view is a new unit, never a second push on the same one. */}
                <ins
                    key={url}
                    ref={unitRef}
                    className="adsbygoogle block w-full"
                    data-ad-client={publisherId}
                    data-ad-slot={config.slot}
                    data-ad-format="auto"
                    data-full-width-responsive="true"
                />
            </div>
        </aside>
    );
}

/**
 * An {@link AdSlot} as a list item that spans the whole grid row. The `<li>` only
 * exists while the slot renders, so a site without ads keeps its exact layout.
 */
export function AdSlotListItem({ placement, className }: Props) {
    const { config } = useAdPlacement(placement);

    if (config === null) {
        return null;
    }

    return (
        <li className={cn('col-span-full list-none', className)}>
            <AdSlot placement={placement} className="my-2" />
        </li>
    );
}
