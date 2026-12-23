/**
 * Pure cookie-consent logic (SRS 22.6). No React, no DOM access: everything
 * takes its inputs as arguments so it can be type-checked and unit tested.
 *
 * Consent is a UX and legal gate only. The server never relies on it.
 */

/** What the visitor picked: every cookie, or only the necessary ones. */
export type ConsentChoice = 'all' | 'necessary';

/** `pending` = not decided yet (or not known yet): behave as declined. */
export type ConsentState = 'granted' | 'denied' | 'pending';

export const CONSENT_COOKIE = 'vbd_consent';

/** 12 months. */
export const CONSENT_MAX_AGE_SECONDS = 60 * 60 * 24 * 365;

/** Bump to ask everyone again, e.g. when a new kind of cookie is introduced. */
const COOKIE_VERSION = 'v1';

/** The stored value of a choice, e.g. `v1-all`. */
function cookieValue(choice: ConsentChoice): string {
    return `${COOKIE_VERSION}-${choice}`;
}

/** The `Set-Cookie` string for `document.cookie`: first-party, Lax, 12 months, Secure on https. */
export function serializeConsentCookie(
    choice: ConsentChoice,
    secure: boolean,
): string {
    return [
        `${CONSENT_COOKIE}=${cookieValue(choice)}`,
        'Path=/',
        `Max-Age=${CONSENT_MAX_AGE_SECONDS}`,
        'SameSite=Lax',
        ...(secure ? ['Secure'] : []),
    ].join('; ');
}

/** The choice stored in a `document.cookie` string; null when absent, unknown or from an older version. */
export function parseConsentCookie(cookies: string): ConsentChoice | null {
    for (const part of cookies.split(';')) {
        const [name, ...rest] = part.trim().split('=');

        if (name !== CONSENT_COOKIE) {
            continue;
        }

        const value = rest.join('=');

        if (value === cookieValue('all')) {
            return 'all';
        }

        if (value === cookieValue('necessary')) {
            return 'necessary';
        }
    }

    return null;
}

type PrivacyNavigator = {
    globalPrivacyControl?: boolean;
    doNotTrack?: string | null;
};

/**
 * Global Privacy Control or Do Not Track is on. Without an explicit choice the
 * visitor is treated as having declined advertising cookies (and is not nagged);
 * an explicit click on "Accept all" still wins.
 */
export function hasPrivacySignal(navigator: PrivacyNavigator): boolean {
    return (
        navigator.globalPrivacyControl === true || navigator.doNotTrack === '1'
    );
}

export type ConsentInputs = {
    /** The `privacy.consent_required` setting. */
    required: boolean;
    /** The cookie has been read in the browser (false while rendering on the server and during hydration). */
    hydrated: boolean;
    choice: ConsentChoice | null;
    privacySignal: boolean;
};

/** Whether advertising (AdSense) may load. Fails closed until the browser has answered. */
export function advertisingConsent({
    required,
    hydrated,
    choice,
    privacySignal,
}: ConsentInputs): ConsentState {
    if (!required) {
        return 'granted';
    }

    if (!hydrated) {
        return 'pending';
    }

    if (choice !== null) {
        return choice === 'all' ? 'granted' : 'denied';
    }

    return privacySignal ? 'denied' : 'pending';
}

/**
 * Whether the banner is on screen: when there is something to consent to, the
 * visitor has not chosen yet (and sends no privacy signal), or reopened it.
 */
export function isBannerVisible({
    applicable,
    reopened,
    ...inputs
}: ConsentInputs & { applicable: boolean; reopened: boolean }): boolean {
    if (!applicable || !inputs.hydrated) {
        return false;
    }

    return reopened || advertisingConsent(inputs) === 'pending';
}
