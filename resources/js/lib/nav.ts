/**
 * Navigation targets, kept in one place so they can later be swapped for
 * Wayfinder helpers (`@/routes`, `@/actions`) without touching the layouts.
 * Paths follow SRS section 19. Pages that do not exist yet are fine.
 */

export const publicNav = {
    home: '/',
    properties: '/properties',
    mapSearch: '/map-search',
    about: '/about',
    contact: '/contact',
    help: '/help',
    faq: '/faq',
    howItWorks: '/how-it-works',
    safety: '/safety',
    terms: '/terms',
    privacy: '/privacy',
} as const;

export const authNav = {
    login: '/login',
    register: '/register',
    forgotPassword: '/forgot-password',
    logout: '/logout',
} as const;

export const dashboardNav = {
    dashboard: '/dashboard',
    myProperties: '/my-properties',
    createProperty: '/my-properties/create',
    inquiries: '/my-inquiries',
    favourites: '/my-favorites',
    visits: '/my-visits',
    savedSearches: '/my-saved-searches',
    support: '/support',
    notifications: '/notifications',
    reviews: '/my-reviews',
    profile: '/profile',
    settings: '/settings',
} as const;

export const adminNav = {
    dashboard: '/admin/dashboard',
    analytics: '/admin/analytics',
    users: '/admin/users',
    properties: '/admin/properties',
    categories: '/admin/property-categories',
    locations: '/admin/locations',
    places: '/admin/places',
    reports: '/admin/property-reports',
    visits: '/admin/visit-requests',
    support: '/admin/support-tickets',
    contactMessages: '/admin/contact-messages',
    homepage: '/admin/homepage',
    pageBanners: '/admin/page-banners',
    pages: '/admin/pages',
    emailTemplates: '/admin/email-templates',
    emailLogs: '/admin/email-logs',
    reviews: '/admin/reviews',
    settings: '/admin/settings',
} as const;

export const homeHref = publicNav.home;

/**
 * Whether admin links get the `/en` prefix in English. SRS 19.3 lists admin
 * routes under `/admin` only; flip to false if `/en/admin/*` is not routed.
 * (AdminLayout hides the language switcher when false.)
 */
export const ADMIN_LOCALIZED = true;

/** Path part of a URL without query/hash and without the `/en` prefix. */
function normalisePath(url: string): string {
    const path = url.split(/[?#]/)[0] || '/';
    const withoutPrefix = path.replace(/^\/en(?=\/|$)/, '');

    return withoutPrefix === ''
        ? '/'
        : withoutPrefix.replace(/\/+$/, '') || '/';
}

/**
 * Is `href` the current page or one of its parents (`/my-properties` is active
 * on `/my-properties/3/edit`)? Home only matches exactly.
 */
export function isActivePath(currentUrl: string, href: string): boolean {
    const current = normalisePath(currentUrl);
    const target = normalisePath(href);

    if (target === '/') {
        return current === '/';
    }

    return current === target || current.startsWith(`${target}/`);
}
