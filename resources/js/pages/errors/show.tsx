import { Head } from '@inertiajs/react';
import { ShieldAlert, TriangleAlert } from 'lucide-react';
import type { ReactNode } from 'react';
import { PlotScene } from '@/components/art/scenes';
import { ButtonLink } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { PublicLayout } from '@/layouts/PublicLayout';
import { publicNav } from '@/lib/nav';

type Props = {
    status: number;
};

const KNOWN_STATUSES = [403, 404, 419, 429, 500, 503] as const;

/**
 * Branded error page (403, 404, 419, 429, 500, 503) rendered through the
 * normal public layout so navigation and language switching still work.
 * Text comes from the `errors.*` i18n keys; unknown statuses use the 500 text.
 */
export default function ErrorPage({ status }: Props) {
    const t = useT();
    const key = (KNOWN_STATUSES as readonly number[]).includes(status)
        ? status
        : 500;
    const Icon = key === 403 ? ShieldAlert : TriangleAlert;

    return (
        <>
            <Head title={t(`errors.${key}.title`)} />
            <div className="mx-auto flex max-w-narrow flex-col items-center px-4 py-16 text-center sm:px-6">
                {key === 404 ? (
                    <PlotScene className="w-64" />
                ) : (
                    <span
                        aria-hidden="true"
                        className="flex size-16 items-center justify-center rounded-full bg-surface-muted text-ink-muted"
                    >
                        <Icon className="size-8" />
                    </span>
                )}
                <p className="mt-6 text-sm font-medium text-ink-muted">
                    {t('errors.code', { code: status })}
                </p>
                <h1 className="mt-2 text-3xl leading-snug font-bold text-ink md:text-4xl">
                    {t(`errors.${key}.title`)}
                </h1>
                <p className="mt-3 max-w-prose text-lg leading-8 text-ink-muted">
                    {t(`errors.${key}.body`)}
                </p>
                <div className="mt-8 flex flex-wrap justify-center gap-3">
                    <ButtonLink href={publicNav.home}>
                        {t('errors.home')}
                    </ButtonLink>
                    <ButtonLink href={publicNav.properties} variant="secondary">
                        {t('errors.browse')}
                    </ButtonLink>
                </div>
            </div>
        </>
    );
}

ErrorPage.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
