import { describe, expect, it } from 'vite-plus/test';
import {
    advertisingConsent,
    CONSENT_COOKIE,
    CONSENT_MAX_AGE_SECONDS,
    hasPrivacySignal,
    isBannerVisible,
    parseConsentCookie,
    serializeConsentCookie,
} from './consent';
import type { ConsentInputs } from './consent';

const asked: ConsentInputs = {
    required: true,
    hydrated: true,
    choice: null,
    privacySignal: false,
};

describe('consent cookie', () => {
    it('is first-party, Lax and lasts 12 months', () => {
        const cookie = serializeConsentCookie('all', false);

        expect(cookie).toContain(`${CONSENT_COOKIE}=v1-all`);
        expect(cookie).toContain('Path=/');
        expect(cookie).toContain(`Max-Age=${CONSENT_MAX_AGE_SECONDS}`);
        expect(cookie).toContain('SameSite=Lax');
        expect(cookie).not.toContain('Secure');
        expect(CONSENT_MAX_AGE_SECONDS).toBe(31_536_000);
    });

    it('is Secure on https', () => {
        expect(serializeConsentCookie('necessary', true)).toContain('Secure');
    });

    it('round-trips both choices among other cookies', () => {
        expect(parseConsentCookie(`a=1; ${CONSENT_COOKIE}=v1-all; b=2`)).toBe(
            'all',
        );
        expect(parseConsentCookie(`${CONSENT_COOKIE}=v1-necessary`)).toBe(
            'necessary',
        );
    });

    it('ignores missing, unknown and older values', () => {
        expect(parseConsentCookie('')).toBeNull();
        expect(parseConsentCookie('a=1; b=2')).toBeNull();
        expect(parseConsentCookie(`${CONSENT_COOKIE}=v0-all`)).toBeNull();
        expect(parseConsentCookie(`${CONSENT_COOKIE}=all`)).toBeNull();
        expect(parseConsentCookie(`x${CONSENT_COOKIE}=v1-all`)).toBeNull();
    });
});

describe('privacy signal', () => {
    it('detects Global Privacy Control and Do Not Track', () => {
        expect(hasPrivacySignal({ globalPrivacyControl: true })).toBe(true);
        expect(hasPrivacySignal({ doNotTrack: '1' })).toBe(true);
        expect(hasPrivacySignal({ doNotTrack: '0' })).toBe(false);
        expect(hasPrivacySignal({ doNotTrack: null })).toBe(false);
        expect(hasPrivacySignal({})).toBe(false);
    });
});

describe('advertisingConsent', () => {
    it('is granted without asking when consent is not required', () => {
        expect(
            advertisingConsent({ ...asked, required: false, hydrated: false }),
        ).toBe('granted');
        expect(
            advertisingConsent({
                ...asked,
                required: false,
                choice: 'necessary',
            }),
        ).toBe('granted');
    });

    it('stays pending until the browser has answered', () => {
        expect(
            advertisingConsent({ ...asked, hydrated: false, choice: 'all' }),
        ).toBe('pending');
    });

    it('waits for a choice, then follows it', () => {
        expect(advertisingConsent(asked)).toBe('pending');
        expect(advertisingConsent({ ...asked, choice: 'all' })).toBe('granted');
        expect(advertisingConsent({ ...asked, choice: 'necessary' })).toBe(
            'denied',
        );
    });

    it('treats a privacy signal as declined, unless the visitor accepts', () => {
        expect(advertisingConsent({ ...asked, privacySignal: true })).toBe(
            'denied',
        );
        expect(
            advertisingConsent({
                ...asked,
                privacySignal: true,
                choice: 'all',
            }),
        ).toBe('granted');
    });
});

describe('isBannerVisible', () => {
    const base = { ...asked, applicable: true, reopened: false };

    it('shows while undecided', () => {
        expect(isBannerVisible(base)).toBe(true);
    });

    it('hides once decided, with a privacy signal, or before hydration', () => {
        expect(isBannerVisible({ ...base, choice: 'all' })).toBe(false);
        expect(isBannerVisible({ ...base, choice: 'necessary' })).toBe(false);
        expect(isBannerVisible({ ...base, privacySignal: true })).toBe(false);
        expect(isBannerVisible({ ...base, hydrated: false })).toBe(false);
    });

    it('never shows when there is nothing to consent to', () => {
        expect(isBannerVisible({ ...base, applicable: false })).toBe(false);
        expect(
            isBannerVisible({ ...base, applicable: false, reopened: true }),
        ).toBe(false);
    });

    it('shows again when reopened, even after a choice', () => {
        expect(
            isBannerVisible({ ...base, choice: 'all', reopened: true }),
        ).toBe(true);
    });
});
