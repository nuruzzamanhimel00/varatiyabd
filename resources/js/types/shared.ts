import type { Auth } from './auth';

export type Locale = 'bn' | 'en';

export type FlashMessages = {
    success?: string;
    error?: string;
    info?: string;
};

export type MapConfig = {
    tileUrl: string;
    attribution: string;
    center: [number, number];
    zoom: number;
};

export type AppConfig = {
    currency: string;
    radiusOptions: number[];
    defaultRadius: number;
    map: MapConfig;
};

export type AdDevice = 'all' | 'desktop' | 'mobile';

/** One configured ad placement (only placements that may render are sent). */
export type AdPlacementConfig = {
    slot: string;
    device: AdDevice;
};

/** Shared `ads` prop: null while ads are off or no publisher id is set. */
export type AdsConfig = {
    publisher_id: string;
    placements: Partial<Record<string, AdPlacementConfig>>;
};

/**
 * Admin settings flagged `public` (SettingDefinition::$public), grouped by
 * settings group. Unset text values are `null`; `maintenance.enabled` only
 * drives the banner admins see (the 503 itself is enforced on the server).
 */
export type PublicSettings = {
    general: {
        contact_email: string | null;
        phone_number: string | null;
        whatsapp: string | null;
        tagline_bn: string | null;
        tagline_en: string | null;
    };
    social: {
        facebook_url: string | null;
        youtube_url: string | null;
        instagram_url: string | null;
        x_url: string | null;
        linkedin_url: string | null;
    };
    maintenance: {
        enabled: boolean;
    };
    /** Map search page and "My location" search switches. */
    map: {
        enabled: boolean;
        gps_enabled: boolean;
        directions: boolean;
    };
    /** Reviews and ratings module; everything review related hides while false. */
    reviews: {
        enabled: boolean;
    };
    privacy: {
        consent_required: boolean;
        banner_text_bn: string | null;
        banner_text_en: string | null;
        policy_url: string | null;
    };
};

/** Props shared with every Inertia page (see HandleInertiaRequests::share). */
import type { PageBannerData } from './banner';
import type { CmsFooterPage } from './cms';

export type SharedProps = {
    name: string;
    locale: Locale;
    auth: Auth;
    flash: FlashMessages;
    unreadNotifications: number;
    ads: AdsConfig | null;
    config: AppConfig;
    settings: PublicSettings;
    /** Admin-created pages that are live and flagged for the footer, in the current language. */
    cmsFooterPages: CmsFooterPage[];
    /** The drawn banner of this page; null on pages without one. */
    banner: PageBannerData | null;
    /** Categories and busiest areas for the public menu and footer, in the current language. */
    siteNav: {
        categories: { slug: string; name: string }[];
        areas: { kind: string; slug: string; name: string }[];
    };
};

/** Typing helper: `usePage<PageProps<{ properties: Paginated<X> }>>()`. */
export type PageProps<
    T extends Record<string, unknown> = Record<string, never>,
> = SharedProps & T;
