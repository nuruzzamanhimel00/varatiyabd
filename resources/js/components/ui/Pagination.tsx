import { ChevronLeft, ChevronRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { localizeDigits } from '@/lib/format';
import { cn } from '@/lib/utils';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import type { PaginatorLink } from '@/types/pagination';

export type PaginationProps = {
    /** The `links` array of a Laravel paginator: `[prev, 1, 2, ..., next]`. */
    links: PaginatorLink[];
    /** Keep the current scroll position when changing page (default: scroll to top). */
    preserveScroll?: boolean;
    className?: string;
};

const itemBase =
    'inline-flex min-h-11 min-w-11 items-center justify-center rounded-pill px-3 text-base font-medium transition-colors duration-150';

/**
 * Pagination for a Laravel paginator's `links` array (query string such as
 * filters is already part of each `url`). `<nav aria-label>`, the current page
 * has `aria-current="page"`, prev/next carry text, and nothing renders when
 * there is a single page. On phones only the current page number is shown.
 * States: default / hover / current (green) / disabled (no link at ends).
 */
export function Pagination({
    links,
    preserveScroll = false,
    className,
}: PaginationProps) {
    const t = useT();
    const { locale } = useLocale();

    // [prev, ...pages, next]: a single page means 3 entries or fewer.
    if (links.length <= 3) {
        return null;
    }

    const previous = links[0];
    const next = links[links.length - 1];
    const pages = links.slice(1, -1);

    const step = (
        link: PaginatorLink,
        label: string,
        icon: ReactNode,
        iconAfter = false,
    ) => {
        const content = (
            <>
                {!iconAfter ? icon : null}
                <span className="hidden sm:inline">{label}</span>
                {iconAfter ? icon : null}
            </>
        );
        const classes = cn(itemBase, 'gap-1 border border-line-strong bg-surface');

        return link.url ? (
            <AppLink
                href={link.url}
                preserveScroll={preserveScroll}
                aria-label={label}
                className={cn(classes, 'text-ink hover:bg-surface-sunken')}
            >
                {content}
            </AppLink>
        ) : (
            <span
                role="link"
                aria-disabled="true"
                aria-label={label}
                className={cn(classes, 'cursor-not-allowed text-ink-subtle opacity-60')}
            >
                {content}
            </span>
        );
    };

    return (
        <nav
            aria-label={t('pagination.label')}
            className={cn('flex justify-center', className)}
        >
            <ul className="flex flex-wrap items-center justify-center gap-1.5">
                <li>
                    {step(
                        previous,
                        t('pagination.previous'),
                        <ChevronLeft aria-hidden="true" className="size-5" />,
                    )}
                </li>
                {pages.map((link, index) => {
                    const label = localizeDigits(
                        link.label.replace(/&hellip;|\.{3}/g, '…'),
                        locale,
                    );
                    const separator = label.trim() === '…';

                    if (separator) {
                        return (
                            <li
                                key={`gap-${index}`}
                                aria-hidden="true"
                                className="hidden px-1 text-ink-subtle sm:block"
                            >
                                …
                            </li>
                        );
                    }

                    return (
                        <li
                            key={`${link.label}-${index}`}
                            className={link.active ? undefined : 'hidden sm:block'}
                        >
                            {link.active || !link.url ? (
                                <span
                                    aria-current={link.active ? 'page' : undefined}
                                    className={cn(
                                        itemBase,
                                        'tabular-nums',
                                        link.active
                                            ? 'bg-brand-600 text-white'
                                            : 'text-ink-subtle',
                                    )}
                                >
                                    {link.active ? (
                                        <>
                                            <span className="sr-only">
                                                {t('pagination.currentPage', {
                                                    page: Number(link.label),
                                                })}
                                            </span>
                                            <span aria-hidden="true">{label}</span>
                                        </>
                                    ) : (
                                        label
                                    )}
                                </span>
                            ) : (
                                <AppLink
                                    href={link.url}
                                    preserveScroll={preserveScroll}
                                    aria-label={t('pagination.goToPage', { page: Number(link.label) })}
                                    className={cn(
                                        itemBase,
                                        'tabular-nums text-ink hover:bg-surface-sunken',
                                    )}
                                >
                                    {label}
                                </AppLink>
                            )}
                        </li>
                    );
                })}
                <li>
                    {step(
                        next,
                        t('pagination.next'),
                        <ChevronRight aria-hidden="true" className="size-5" />,
                        true,
                    )}
                </li>
            </ul>
        </nav>
    );
}
