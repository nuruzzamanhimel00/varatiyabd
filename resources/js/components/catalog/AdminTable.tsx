import type { ReactNode } from 'react';
import { Skeleton } from '@/components/ui';
import { cn } from '@/lib/utils';

export type AdminTableColumn<T> = {
    key: string;
    header: ReactNode;
    cell: (row: T, index: number) => ReactNode;
    /** Extra classes for the cell (e.g. width, alignment). */
    className?: string;
    /** Accessible name when `header` is empty or icon-only. */
    label?: string;
};

export type AdminTableProps<T> = {
    caption: string;
    columns: AdminTableColumn<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    /** Dim the rows and show skeletons while a visit is loading. */
    loading?: boolean;
    /** Marks a row as muted, e.g. inactive. */
    rowClassName?: (row: T) => string | undefined;
};

/**
 * Responsive data table: a real `<table>` from `md` up, stacked labelled
 * cards on phones (no horizontal scroll at 375px). The caption is the
 * accessible name; `loading` swaps the body for skeleton rows.
 */
export function AdminTable<T>({
    caption,
    columns,
    rows,
    rowKey,
    loading = false,
    rowClassName,
}: AdminTableProps<T>) {
    return (
        <div
            role="region"
            aria-label={caption}
            tabIndex={0}
            className="relative overflow-x-auto rounded-card border border-line bg-surface shadow-card"
        >
            <table
                className="block w-full border-collapse text-left md:table"
                aria-busy={loading || undefined}
            >
                <caption className="sr-only">{caption}</caption>
                <thead
                    role="rowgroup"
                    className="hidden bg-surface-muted md:table-header-group"
                >
                    <tr role="row">
                        {columns.map((column) => (
                            <th
                                key={column.key}
                                scope="col"
                                role="columnheader"
                                className={cn(
                                    'border-b border-line px-4 py-3 text-sm font-semibold text-ink-muted',
                                    column.className,
                                )}
                            >
                                {column.header || (
                                    <span className="sr-only">
                                        {column.label}
                                    </span>
                                )}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody
                    role="rowgroup"
                    className="block divide-y divide-line md:table-row-group"
                >
                    {loading
                        ? Array.from({ length: 4 }, (_, index) => (
                              <tr
                                  role="row"
                                  key={`skeleton-${index}`}
                                  className="block px-4 py-3 md:table-row md:p-0"
                              >
                                  {columns.map((column) => (
                                      <td
                                          key={column.key}
                                          role="cell"
                                          className="block py-1.5 md:table-cell md:px-4 md:py-3.5"
                                      >
                                          <Skeleton className="h-5 w-full max-w-48" />
                                      </td>
                                  ))}
                              </tr>
                          ))
                        : rows.map((row, index) => (
                              <tr
                                  role="row"
                                  key={rowKey(row)}
                                  className={cn(
                                      'block px-4 py-3 md:table-row md:p-0',
                                      rowClassName?.(row),
                                  )}
                              >
                                  {columns.map((column) => (
                                      <td
                                          key={column.key}
                                          role="cell"
                                          className={cn(
                                              'flex items-start justify-between gap-4 py-1.5 md:table-cell md:px-4 md:py-3.5 md:align-middle',
                                              column.className,
                                          )}
                                      >
                                          {column.header ? (
                                              <span className="shrink-0 text-sm font-medium text-ink-muted md:hidden">
                                                  {column.header}
                                              </span>
                                          ) : null}
                                          <div className="min-w-0 text-end md:text-start">
                                              {column.cell(row, index)}
                                          </div>
                                      </td>
                                  ))}
                              </tr>
                          ))}
                </tbody>
            </table>
        </div>
    );
}
