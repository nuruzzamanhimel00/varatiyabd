import type { Bilingual, HomeImageData } from './home';

/** Banner of the current public page (`PageBanners::present()`); null on pages without one. */
export type PageBannerData = {
    key: string;
    /** Whether the drawing shows; the text is used either way. */
    visible: boolean;
    /** Null where the page has its own heading. */
    title: string | null;
    subtitle: string | null;
    art: string;
    /** A picture uploaded by an admin, shown instead of the drawing. */
    image: HomeImageData;
};

export type BannerSummary = {
    key: string;
    name: string;
    visible: boolean;
    customised: boolean;
    art: string;
    /** Address of the page; null when there are many (categories, areas). */
    url: string | null;
};

export type BannerForm = BannerSummary & {
    title: Bilingual | null;
    subtitle: Bilingual | null;
    image_url: string | null;
};
