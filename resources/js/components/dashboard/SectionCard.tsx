import { useId } from 'react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { Card, CardBody, CardHeader, CardTitle } from '@/components/ui';
import { cn } from '@/lib/utils';

export type SectionCardProps = {
    title: string;
    /** Optional "view all" style link shown beside the title. */
    action?: { href: string; label: string };
    children: ReactNode;
    className?: string;
    bodyClassName?: string;
};

/** Titled card section with an optional header link; `aria-labelledby` wired up. */
export function SectionCard({
    title,
    action,
    children,
    className,
    bodyClassName,
}: SectionCardProps) {
    const titleId = useId();

    return (
        <Card as="section" aria-labelledby={titleId} className={className}>
            <CardHeader className="flex flex-wrap items-center justify-between gap-2">
                <CardTitle id={titleId}>{title}</CardTitle>
                {action ? (
                    <AppLink
                        href={action.href}
                        className="inline-flex min-h-11 items-center rounded-control px-1 text-base font-semibold text-brand-700 underline-offset-4 hover:underline"
                    >
                        {action.label}
                    </AppLink>
                ) : null}
            </CardHeader>
            <CardBody className={cn(bodyClassName)}>{children}</CardBody>
        </Card>
    );
}
