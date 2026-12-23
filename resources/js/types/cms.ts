import type { PaginatedData } from './engagement';

export type { PaginatedData };

export type CmsState = 'draft' | 'scheduled' | 'live';
export type CmsKind = 'static' | 'custom';
export type CmsPublication = 'draft' | 'published' | 'scheduled';

export type CmsFaq = { question: string; answer: string };

export type CmsSection = {
    heading: string;
    paragraphs: string[];
    items: string[];
    steps: string[];
};

/** Stored shape of a page's text: structured plain text, never HTML. */
export type CmsContent = { sections: CmsSection[]; faqs: CmsFaq[] };

/** One row of the admin list. */
export type CmsPageRow = {
    id: number;
    slug: string;
    kind: CmsKind;
    state: CmsState;
    title: string;
    show_in_footer: boolean;
    published_at: string | null;
    updated_at: string | null;
    updated_by: string | null;
    url: string;
};

/** A built-in page in the admin list: default text until it is customised. */
export type CmsBuiltinRow = {
    slug: string;
    title: string;
    url: string;
    override_id: number | null;
    state: CmsState | null;
};

export type CmsPageForm = {
    id: number | null;
    slug: string;
    kind: CmsKind;
    state: CmsState;
    publication: CmsPublication;
    published_at: string;
    title_bn: string;
    title_en: string;
    lead_bn: string;
    lead_en: string;
    content_bn: CmsContent;
    content_en: CmsContent;
    seo_title_bn: string;
    seo_title_en: string;
    seo_description_bn: string;
    seo_description_en: string;
    show_in_footer: boolean;
    sort_order: number;
    is_legal_draft: boolean;
    og_image_url: string | null;
    public_url: string | null;
    updated_at: string | null;
    updated_by: string | null;
};

/** The built-in default text of one language (what shows without an override). */
export type CmsDefaultText = {
    title: string;
    lead: string;
    description: string;
    content: CmsContent;
};

/** A custom page linked from the public footer. */
export type CmsFooterPage = { slug: string; title: string; url: string };
