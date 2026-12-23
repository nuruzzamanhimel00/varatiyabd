import { usePage } from '@inertiajs/react';
import { useCallback, useSyncExternalStore } from 'react';
import {
    advertisingConsent,
    hasPrivacySignal,
    isBannerVisible,
    parseConsentCookie,
    serializeConsentCookie,
} from '@/lib/consent';
import type { ConsentChoice, ConsentState } from '@/lib/consent';
import type { PublicSettings, SharedProps } from '@/types/shared';

/**
 * Browser-side consent store, shared by every component. It is a module-level
 * store (not React context) so the choice survives layout changes and any code
 * can read it. The first browser read of the cookie sets `hydrated`; while
 * rendering on the server and during hydration the server snapshot applies,
 * so markup always matches and everything stays "pending" (fails closed).
 */
type StoreState = {
    hydrated: boolean;
    choice: ConsentChoice | null;
    /** The visitor reopened the banner (footer "Cookie settings"). */
    reopened: boolean;
    privacySignal: boolean;
};

const SERVER_STATE: StoreState = {
    hydrated: false,
    choice: null,
    reopened: false,
    privacySignal: false,
};

let state: StoreState | null = null;
let opener: HTMLElement | null = null;
const listeners = new Set<() => void>();

function readState(): StoreState {
    state ??= {
        hydrated: true,
        choice: parseConsentCookie(document.cookie),
        reopened: false,
        privacySignal: hasPrivacySignal(navigator),
    };

    return state;
}

function update(patch: Partial<StoreState>): void {
    state = { ...readState(), ...patch };
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

/** Store the choice in a first-party cookie and in memory. */
function choose(choice: ConsentChoice): void {
    try {
        document.cookie = serializeConsentCookie(
            choice,
            window.location.protocol === 'https:',
        );
    } catch {
        // Cookies blocked: the choice still applies for this page view.
    }

    update({ choice, reopened: false });
    restoreFocus();
}

function restoreFocus(): void {
    const target = opener;
    opener = null;

    if (target?.isConnected) {
        target.focus();
    }
}

export type UseConsent = {
    /** The setting is on and something (ads) is active that needs consent. */
    applicable: boolean;
    /** May advertising load? `pending` and `denied` both mean no. */
    advertising: ConsentState;
    choice: ConsentChoice | null;
    bannerVisible: boolean;
    /** True when the visitor opened the banner (focus it, allow closing it). */
    reopened: boolean;
    acceptAll: () => void;
    acceptNecessary: () => void;
    /** Reopen the banner; pass the trigger so focus returns to it afterwards. */
    openSettings: (trigger?: HTMLElement | null) => void;
    closeBanner: () => void;
};

/**
 * Cookie consent for the current visitor.
 *
 * With `privacy.consent_required` off, advertising is always `granted`. With it
 * on, advertising is `granted` only after "Accept all"; "Only necessary" or a
 * browser privacy signal (GPC / DNT) without a choice means `denied`. The
 * banner and the footer link ({@link UseConsent.applicable}) only exist while
 * ads are active, because nothing else needs consent yet. Without a shared
 * `settings.privacy` prop it fails closed (consent required).
 */
export function useConsent(): UseConsent {
    const { props } = usePage<SharedProps>();
    const privacy = (props.settings as Partial<PublicSettings> | undefined)
        ?.privacy;
    const required = privacy?.consent_required ?? true;
    const applicable = required && props.ads != null;

    const snapshot = useSyncExternalStore(
        subscribe,
        readState,
        () => SERVER_STATE,
    );

    const inputs = { required, ...snapshot };

    const acceptAll = useCallback(() => choose('all'), []);
    const acceptNecessary = useCallback(() => choose('necessary'), []);
    const openSettings = useCallback((trigger?: HTMLElement | null) => {
        opener = trigger ?? null;
        update({ reopened: true });
    }, []);
    const closeBanner = useCallback(() => {
        update({ reopened: false });
        restoreFocus();
    }, []);

    return {
        applicable,
        advertising: advertisingConsent(inputs),
        choice: snapshot.choice,
        bannerVisible: isBannerVisible({ ...inputs, applicable }),
        reopened: snapshot.reopened,
        acceptAll,
        acceptNecessary,
        openSettings,
        closeBanner,
    };
}
