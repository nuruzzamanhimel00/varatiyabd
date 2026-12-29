import { usePage } from '@inertiajs/react';
import { ExternalLink, Pencil } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { Scene } from '@/components/art/scenes';
import { PageTitle } from '@/components/PageTitle';
import { Badge, ButtonLink } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { edit } from '@/routes/admin/page-banners';
import type { BannerSummary } from '@/types/banner';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{ banners: BannerSummary[] }>;

/** The public pages with a banner; each opens its editor. */
export default function PageBanners() {
    const t = useT();
    const { banners } = usePage<Props>().props;

    return (
        <>
            <PageTitle title={t('banners.title')} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('banners.title')}
                </h1>
                <p className="mt-1 max-w-2xl text-base text-ink-muted">
                    {t('banners.intro')}
                </p>
                <ul className="mt-6 divide-y divide-line rounded-card border border-line bg-surface shadow-card">
                    {banners.map((banner) => (
                        <li
                            key={banner.key}
                            className="flex flex-wrap items-center gap-4 p-4"
                        >
                            <div className="h-16 w-28 shrink-0 overflow-hidden rounded-control bg-brand-900 px-1 pt-1">
                                <Scene art={banner.art} />
                            </div>
                            <h2 className="flex min-w-0 flex-1 basis-40 flex-wrap items-center gap-2 text-lg font-semibold text-ink">
                                {banner.name}
                                {!banner.visible ? (
                                    <Badge>{t('banners.hidden')}</Badge>
                                ) : null}
                                {banner.customised ? (
                                    <Badge tone="brand">
                                        {t('banners.changed')}
                                    </Badge>
                                ) : null}
                            </h2>
                            <div className="flex items-center gap-2">
                                {banner.url ? (
                                    <AppLink
                                        href={banner.url}
                                        aria-label={`${banner.name}: ${t('banners.view')}`}
                                        className="inline-flex size-11 items-center justify-center rounded-control text-brand-700 hover:bg-surface-sunken"
                                    >
                                        <ExternalLink
                                            aria-hidden="true"
                                            className="size-5"
                                        />
                                    </AppLink>
                                ) : null}
                                <ButtonLink
                                    href={edit.url(banner.key)}
                                    variant="outline"
                                    size="sm"
                                    aria-label={t('catalog.common.editNamed', {
                                        name: banner.name,
                                    })}
                                    leadingIcon={
                                        <Pencil
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                    }
                                >
                                    {t('common.edit')}
                                </ButtonLink>
                            </div>
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}

PageBanners.layout = (page: ReactNode) => <AdminLayout>{page}</AdminLayout>;
