import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useLocale } from '@/hooks/useLocale';
import { isExternalHref, localizedHref, toRelativeUrl } from '@/lib/locale';

export type AppLinkProps = Omit<InertiaLinkProps, 'href'> & {
    href: string;
    /** Skip the `/en` prefix (e.g. admin routes). Defaults to true. */
    localize?: boolean;
};

const PLAIN_ANCHOR_ATTRIBUTES = [
    'id',
    'title',
    'lang',
    'hrefLang',
    'download',
    'role',
];

/** Only plain-anchor attributes survive on the external (non-Inertia) branch. */
function anchorAttributes(props: Record<string, unknown>) {
    const kept: Record<string, unknown> = {};

    for (const [name, value] of Object.entries(props)) {
        if (
            name.startsWith('aria-') ||
            name.startsWith('data-') ||
            PLAIN_ANCHOR_ATTRIBUTES.includes(name)
        ) {
            kept[name] = value;
        }
    }

    return kept;
}

/**
 * The one link component for the app. Internal paths go through Inertia's
 * `<Link>` (client-side visit) with the `/en` prefix added for English.
 * External URLs and `mailto:`/`tel:` render a plain `<a>`.
 *
 * States: default / hover / focus-visible come from the caller's classes
 * (the global focus ring applies automatically).
 */
export function AppLink({ href, localize = true, ...props }: AppLinkProps) {
    const { locale } = useLocale();
    const target = toRelativeUrl(href);

    if (isExternalHref(target)) {
        const opensNewTab = props.target === '_blank';

        return (
            <a
                {...anchorAttributes(props)}
                href={target}
                className={props.className}
                onClick={props.onClick}
                target={props.target}
                rel={
                    opensNewTab
                        ? (props.rel ?? 'noopener noreferrer')
                        : props.rel
                }
            >
                {props.children}
            </a>
        );
    }

    return (
        <Link
            href={localize ? localizedHref(target, locale) : target}
            {...props}
        />
    );
}
