import { router, usePage } from '@inertiajs/react';
import { ExternalLink, Pencil } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { ReorderButtons } from '@/components/catalog/ReorderButtons';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { Badge, Button, ButtonLink } from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AdminLayout } from '@/layouts';
import { moveItem } from '@/lib/cms';
import { publicNav } from '@/lib/nav';
import { edit, layout } from '@/routes/admin/homepage';
import type { HomeSectionSummary } from '@/types/home';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{ sections: HomeSectionSummary[] }>;

/** Order and visibility of the home page sections. Each change is saved at once. */
export default function HomePageSections() {
    const t = useT();
    const localize = useLocalizedUrl();
    const { sections } = usePage<Props>().props;
    const [saving, setSaving] = useState(false);

    const save = (next: HomeSectionSummary[]) => {
        router.put(
            localize(layout.url()),
            {
                sections: next.map(({ key, visible }) => ({ key, visible })),
            },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <>
            <PageTitle title={t('home.admin.title')} />
            <div className="mx-auto max-w-4xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="max-w-2xl">
                        <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                            {t('home.admin.title')}
                        </h1>
                        <p className="mt-1 text-base text-ink-muted">
                            {t('home.admin.intro')}
                        </p>
                    </div>
                    <AppLink
                        href={publicNav.home}
                        className="inline-flex min-h-11 items-center gap-2 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                    >
                        <ExternalLink aria-hidden="true" className="size-4" />
                        {t('home.admin.view')}
                    </AppLink>
                </div>

                <ol
                    aria-busy={saving}
                    className="mt-6 divide-y divide-line rounded-card border border-line bg-surface shadow-card"
                >
                    {sections.map((section, index) => {
                        const hero = section.key === 'hero';

                        return (
                            <li
                                key={section.key}
                                className="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div className="min-w-0">
                                    <h2 className="flex flex-wrap items-center gap-2 text-lg font-semibold text-ink">
                                        {section.name}
                                        {!section.visible ? (
                                            <Badge>
                                                {t('home.admin.hidden')}
                                            </Badge>
                                        ) : null}
                                    </h2>
                                    <p className="text-base break-words text-ink-muted">
                                        {section.title}
                                    </p>
                                </div>
                                <div className="flex shrink-0 flex-wrap items-center gap-1">
                                    {hero ? (
                                        <span className="px-2 text-sm text-ink-muted">
                                            {t('home.admin.heroFixed')}
                                        </span>
                                    ) : (
                                        <>
                                            <ReorderButtons
                                                name={section.name}
                                                pending={saving}
                                                disableUp={index <= 1}
                                                disableDown={
                                                    index ===
                                                    sections.length - 1
                                                }
                                                onMove={(direction) =>
                                                    save(
                                                        moveItem(
                                                            sections,
                                                            index,
                                                            direction === 'up'
                                                                ? -1
                                                                : 1,
                                                        ),
                                                    )
                                                }
                                            />
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                disabled={saving}
                                                aria-label={t(
                                                    section.visible
                                                        ? 'home.admin.hideNamed'
                                                        : 'home.admin.showNamed',
                                                    { name: section.name },
                                                )}
                                                onClick={() =>
                                                    save(
                                                        sections.map((item) =>
                                                            item.key ===
                                                            section.key
                                                                ? {
                                                                      ...item,
                                                                      visible:
                                                                          !item.visible,
                                                                  }
                                                                : item,
                                                        ),
                                                    )
                                                }
                                            >
                                                {t(
                                                    section.visible
                                                        ? 'home.admin.hide'
                                                        : 'home.admin.show',
                                                )}
                                            </Button>
                                        </>
                                    )}
                                    <ButtonLink
                                        href={edit.url(section.key)}
                                        variant="outline"
                                        size="sm"
                                        aria-label={t(
                                            'catalog.common.editNamed',
                                            { name: section.name },
                                        )}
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
                        );
                    })}
                </ol>
            </div>
        </>
    );
}

HomePageSections.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
