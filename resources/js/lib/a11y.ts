import { router } from '@inertiajs/react';

const MAIN_ID = 'main-content';
const ANNOUNCER_ID = 'route-announcer';

/** Controls that carry an error (set by `FormField`) or sit in an errored fieldset. */
const INVALID_SELECTOR = '[aria-invalid="true"]';
const FOCUSABLE_IN_GROUP =
    'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])';

/**
 * Focus the first field that failed validation. Prefers the open modal dialog
 * (so report / contact forms inside dialogs work), then `<main>`.
 * Also handles `FieldGroup` errors (radio / checkbox groups), which have a
 * `role="alert"` message inside a `<fieldset>` but no `aria-invalid` control.
 */
export function focusFirstInvalid(root?: ParentNode | null): boolean {
    const scope: ParentNode =
        root ??
        document.querySelector('dialog[open]') ??
        document.getElementById(MAIN_ID) ??
        document;

    let target = scope.querySelector<HTMLElement>(INVALID_SELECTOR);

    if (!target) {
        const groupAlert = scope.querySelector<HTMLElement>(
            'fieldset [role="alert"]',
        );

        target =
            groupAlert
                ?.closest('fieldset')
                ?.querySelector<HTMLElement>(FOCUSABLE_IN_GROUP) ?? null;
    }

    if (!target) {
        return false;
    }

    target.focus({ preventScroll: false });

    if (typeof target.scrollIntoView === 'function') {
        target.scrollIntoView({ block: 'center' });
    }

    return true;
}

/** Run after React has committed the error markup (retries for ~0.3s). */
export function focusFirstInvalidSoon(root?: ParentNode | null): void {
    let attempts = 0;

    const tryFocus = () => {
        attempts += 1;

        if (!focusFirstInvalid(root) && attempts < 20) {
            window.setTimeout(() => window.requestAnimationFrame(tryFocus), 16);
        }
    };

    window.requestAnimationFrame(tryFocus);
}

function ensureAnnouncer(): HTMLElement {
    let region = document.getElementById(ANNOUNCER_ID);

    if (!region) {
        region = document.createElement('div');
        region.id = ANNOUNCER_ID;
        region.className = 'sr-only';
        region.setAttribute('aria-live', 'polite');
        region.setAttribute('aria-atomic', 'true');
        document.body.appendChild(region);
    }

    return region;
}

function movePageFocus(): void {
    const main = document.getElementById(MAIN_ID);
    const heading = main?.querySelector<HTMLElement>('h1') ?? null;
    const target = heading ?? main;

    if (!target) {
        return;
    }

    if (!target.hasAttribute('tabindex')) {
        target.setAttribute('tabindex', '-1');
        target.classList.add('focus:outline-none');
    }

    target.focus({ preventScroll: true });
}

type VisitLike = {
    only?: string[];
    except?: string[];
    preserveScroll?: unknown;
    preserveState?: unknown;
};

/**
 * Wire router-level accessibility once:
 * - after a real page change, move focus to the page `<h1>` (or `<main>`)
 *   without scrolling, and announce the document title in a polite live region;
 * - after a validation error, focus the first invalid field.
 * Partial reloads, `preserveScroll` / `preserveState` visits and same-URL
 * reloads (filters, polling, favourite toggles) leave focus alone.
 */
export function initRouterAccessibility(): void {
    if (typeof window === 'undefined') {
        return;
    }

    let skipNext = false;
    let lastPath = window.location.pathname;

    router.on('before', (event) => {
        const visit = event.detail.visit as VisitLike;

        skipNext =
            (visit.only?.length ?? 0) > 0 ||
            (visit.except?.length ?? 0) > 0 ||
            visit.preserveScroll === true ||
            visit.preserveState === true;
    });

    router.on('navigate', (event) => {
        const path = new URL(event.detail.page.url, window.location.origin)
            .pathname;
        const hasErrors =
            Object.keys(
                (event.detail.page.props as { errors?: object }).errors ?? {},
            ).length > 0;
        const skip = skipNext || hasErrors || path === lastPath;

        lastPath = path;
        skipNext = false;

        if (skip) {
            return;
        }

        window.requestAnimationFrame(() => {
            window.setTimeout(() => {
                movePageFocus();
                ensureAnnouncer().textContent = document.title;
            }, 50);
        });
    });

    router.on('error', () => {
        focusFirstInvalidSoon();
    });
}
