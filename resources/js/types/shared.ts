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

/** Props shared with every Inertia page (see HandleInertiaRequests::share). */
export type SharedProps = {
    name: string;
    locale: Locale;
    auth: Auth;
    flash: FlashMessages;
    unreadNotifications: number;
    config: AppConfig;
};

/** Typing helper: `usePage<PageProps<{ properties: Paginated<X> }>>()`. */
export type PageProps<
    T extends Record<string, unknown> = Record<string, never>,
> = SharedProps & T;
