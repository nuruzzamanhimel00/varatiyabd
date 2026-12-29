import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { BuildingKind } from '@/components/art/Building';
import { Scene } from '@/components/art/scenes';
import { HomeImage } from '@/components/home/HomeImage';
import { cn } from '@/lib/utils';
import type { PageProps } from '@/types/shared';

/** The drawing (or the admin's picture) of a banner, filling its box. */
export function BannerArt({ lead }: { lead?: BuildingKind }) {
    const { banner } = usePage<PageProps>().props;

    if (!banner) {
        return null;
    }

    return banner.image ? (
        <HomeImage
            image={banner.image}
            alt=""
            sizes="(min-width: 1024px) 32rem, 100vw"
            width={1600}
            height={1200}
            priority
        />
    ) : (
        <Scene art={banner.art} lead={lead} />
    );
}

/**
 * Heading of a public page. With the banner on, it sits on a low dusk-green panel next to the
 * page's drawing; switched off in the admin panel, it is a plain heading.
 */
export function PageBanner({
    title,
    subtitle,
    lead,
    low = false,
}: {
    title: string;
    subtitle?: ReactNode;
    lead?: BuildingKind;
    /** Leaves the subtitle out on small screens, so the content below stays in view. */
    low?: boolean;
}) {
    const { banner } = usePage<PageProps>().props;

    if (!banner?.visible) {
        return (
            <header className="mt-3 max-w-narrow">
                <h1 className="text-3xl leading-snug font-bold text-ink md:text-4xl">
                    {title}
                </h1>
                {subtitle ? (
                    <p className="mt-3 text-lg leading-8 text-ink-muted">
                        {subtitle}
                    </p>
                ) : null}
            </header>
        );
    }

    return (
        <header className="mt-3 grid overflow-hidden rounded-sheet bg-brand-900 text-white md:grid-cols-[minmax(0,1fr)_minmax(0,24rem)]">
            <div className="self-center px-5 pt-6 pb-4 sm:px-8 md:py-8">
                <h1 className="text-2xl leading-snug font-bold sm:text-3xl">
                    {title}
                </h1>
                {subtitle ? (
                    <p
                        className={cn(
                            'mt-2 max-w-prose text-base leading-7 text-brand-100',
                            low && 'hidden md:block',
                        )}
                    >
                        {subtitle}
                    </p>
                ) : null}
            </div>
            <div className="relative h-24 self-end overflow-hidden px-4 md:h-44 md:pt-4">
                <BannerArt lead={lead} />
            </div>
        </header>
    );
}
