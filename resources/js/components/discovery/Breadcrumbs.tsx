import { ChevronRight } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';

export type Crumb = {
    label: string;
    /** Omit on the last (current) item. */
    href?: string;
};

export type BreadcrumbsProps = {
    items: Crumb[];
    className?: string;
};

/**
 * `<nav aria-label="Breadcrumb">` with an ordered list; the last item is the
 * current page (`aria-current="page"`). Long labels wrap rather than truncate.
 */
export function Breadcrumbs({ items, className }: BreadcrumbsProps) {
    const t = useT();

    return (
        <nav aria-label={t('discovery.breadcrumb')} className={className}>
            <ol className="flex flex-wrap items-center gap-x-1 gap-y-0.5 text-sm text-ink-muted">
                {items.map((item, index) => {
                    const last = index === items.length - 1;

                    return (
                        <li
                            key={`${item.label}-${index}`}
                            className="flex items-center gap-1"
                        >
                            {item.href && !last ? (
                                <AppLink
                                    href={item.href}
                                    className="inline-flex min-h-11 items-center rounded-control px-1 underline-offset-4 hover:text-ink hover:underline"
                                >
                                    {item.label}
                                </AppLink>
                            ) : (
                                <span
                                    aria-current={last ? 'page' : undefined}
                                    className={cn(
                                        'px-1',
                                        last && 'font-medium text-ink',
                                    )}
                                >
                                    {item.label}
                                </span>
                            )}
                            {last ? null : (
                                <ChevronRight
                                    aria-hidden="true"
                                    className="size-4 text-ink-subtle rtl:rotate-180"
                                />
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
