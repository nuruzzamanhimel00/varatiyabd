import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import type { AppLinkProps } from '@/components/AppLink';
import { cn } from '@/lib/utils';
import { buttonVariants } from './Button';
import type { ButtonSize, ButtonVariant } from './Button';

export type ButtonLinkProps = Omit<AppLinkProps, 'size'> & {
    variant?: ButtonVariant;
    size?: ButtonSize;
    fullWidth?: boolean;
    leadingIcon?: ReactNode;
    trailingIcon?: ReactNode;
};

/**
 * A navigation link that looks like a Button (same tokens, same 44px target).
 * Use for navigation; use `Button` for actions. Renders an Inertia `<Link>`
 * for internal paths and a plain `<a>` for external ones (see AppLink).
 */
export function ButtonLink({
    variant,
    size,
    fullWidth,
    leadingIcon,
    trailingIcon,
    className,
    children,
    ...props
}: ButtonLinkProps) {
    return (
        <AppLink
            className={cn(buttonVariants({ variant, size, fullWidth }), className)}
            {...props}
        >
            {leadingIcon}
            {children}
            {trailingIcon}
        </AppLink>
    );
}
