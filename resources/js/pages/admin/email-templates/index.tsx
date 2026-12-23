import { usePage } from '@inertiajs/react';
import { Pencil, ScrollText } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { PageTitle } from '@/components/PageTitle';
import { Badge } from '@/components/ui/Badge';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { index as logsIndex } from '@/routes/admin/email-logs';
import { edit } from '@/routes/admin/email-templates';
import type { PageProps } from '@/types/shared';

type TemplateRow = {
    type: string;
    category: string;
    customised: boolean;
};

type Props = PageProps<{ templates: TemplateRow[] }>;

export default function EmailTemplatesIndex() {
    const t = useT();
    const { templates } = usePage<Props>().props;

    return (
        <>
            <PageTitle title={t('email.templates.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('email.templates.title')}
                        </h1>
                        <p className="mt-1 max-w-prose text-base text-ink-muted">
                            {t('email.templates.lead')}
                        </p>
                    </div>
                    <ButtonLink
                        href={logsIndex.url()}
                        variant="outline"
                        leadingIcon={
                            <ScrollText aria-hidden="true" className="size-5" />
                        }
                    >
                        {t('email.templates.logLink')}
                    </ButtonLink>
                </div>

                <ul
                    aria-label={t('email.templates.list')}
                    className="mt-6 space-y-3"
                >
                    {templates.map((template) => (
                        <li
                            key={template.type}
                            className="flex flex-col gap-3 rounded-card border border-line bg-surface p-4 shadow-card sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div className="min-w-0 space-y-1">
                                <h2 className="text-lg font-semibold text-ink">
                                    <AppLink
                                        href={edit.url(template.type)}
                                        className="break-words hover:underline"
                                    >
                                        {t(`email.type.${template.type}`)}
                                    </AppLink>
                                </h2>
                                <p className="flex flex-wrap items-center gap-2 text-sm text-ink-muted">
                                    <Badge tone="neutral">
                                        {t(
                                            `email.category.${template.category}`,
                                        )}
                                    </Badge>
                                    <Badge
                                        tone={
                                            template.customised
                                                ? 'brand'
                                                : 'neutral'
                                        }
                                    >
                                        {template.customised
                                            ? t('email.templates.customised')
                                            : t('email.templates.default')}
                                    </Badge>
                                </p>
                            </div>
                            <ButtonLink
                                href={edit.url(template.type)}
                                variant="outline"
                                leadingIcon={
                                    <Pencil
                                        aria-hidden="true"
                                        className="size-5"
                                    />
                                }
                            >
                                {t('email.templates.edit')}
                            </ButtonLink>
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}

EmailTemplatesIndex.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
