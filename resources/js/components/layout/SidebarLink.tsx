import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { cn } from '@/lib/utils';

export type SidebarLinkProps = {
    href: string;
    icon?: ReactNode;
    children: ReactNode;
    active: boolean;
    /** `dark` = navy admin sidebar, `light` = user dashboard sidebar. */
    tone?: 'light' | 'dark';
    localize?: boolean;
    /** Right-aligned badge, e.g. a count. */
    trailing?: ReactNode;
    onNavigate?: () => void;
};

/**
 * Sidebar / drawer navigation item: 44px target, icon + text, filled pill when
 * active (`aria-current="page"`, so it is not colour only).
 * Contrast: white on brand-600 5.02:1; slate-300 on navy-900 11.1:1.
 */
export function SidebarLink({
    href,
    icon,
    children,
    active,
    tone = 'light',
    localize = true,
    trailing,
    onNavigate,
}: SidebarLinkProps) {
    return (
        <AppLink
            href={href}
            localize={localize}
            aria-current={active ? 'page' : undefined}
            onClick={onNavigate}
            className={cn(
                'flex min-h-11 items-center gap-3 rounded-pill px-4 py-2 text-base font-medium transition-colors duration-150 [&>svg]:size-5 [&>svg]:shrink-0',
                tone === 'dark' && 'focus-visible:outline-white',
                active
                    ? 'bg-brand-600 text-white'
                    : tone === 'dark'
                      ? 'text-slate-300 hover:bg-navy-800 hover:text-white'
                      : 'text-ink-muted hover:bg-surface-sunken hover:text-ink',
            )}
        >
            {icon}
            <span className="min-w-0 flex-1">{children}</span>
            {trailing}
        </AppLink>
    );
}
