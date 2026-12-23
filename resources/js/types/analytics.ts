/** Shape of `App\Services\AdminAnalytics::summary()` (aggregate numbers only). */

export type AnalyticsRange = 7 | 30 | 90;

export type AnalyticsKpi = {
    current: number;
    previous: number;
    /** Percent change against the previous equal period; null when it had none. */
    change: number | null;
};

export type AnalyticsKpiKey =
    | 'users'
    | 'listings'
    | 'approved'
    | 'views'
    | 'inquiries'
    | 'visits'
    | 'tickets'
    | 'reports';

export type AnalyticsPoint = {
    /** Dhaka calendar day, `YYYY-MM-DD`. */
    date: string;
    value: number;
};

export type AnalyticsSeriesKey = 'views' | 'inquiries' | 'listings' | 'users';

export type AnalyticsFunnelStep = {
    key: 'views' | 'inquiries' | 'visits' | 'accepted';
    count: number;
};

export type AnalyticsTopProperty = {
    id: number;
    title: string;
    slug: string;
    status: string;
    public: boolean;
    views: number;
};

export type AnalyticsLocation = {
    district_bn: string;
    district_en: string;
    upazila_bn: string | null;
    upazila_en: string | null;
    total: number;
};

export type AnalyticsCategory = {
    name_bn: string;
    name_en: string;
    total: number;
};

export type AnalyticsData = {
    range: AnalyticsRange;
    from: string;
    to: string;
    generated_at: string;
    kpis: Record<AnalyticsKpiKey, AnalyticsKpi>;
    series: Record<AnalyticsSeriesKey, AnalyticsPoint[]>;
    funnel: AnalyticsFunnelStep[];
    top_properties: AnalyticsTopProperty[];
    top_locations: {
        listings: AnalyticsLocation[];
        views: AnalyticsLocation[];
    };
    categories: AnalyticsCategory[];
    statuses: Record<string, number>;
};
