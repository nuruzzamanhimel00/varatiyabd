import type {
    CategoryTile,
    FilterLists,
    PopularArea,
    SeoData,
} from './discovery';
import type { PropertyCardData } from './property';

/** A picture in three widths (`HomeImages::urls()`); null when its file name is unknown. */
export type HomeImageData = { src: string; srcset: string } | null;

export type HomeItem = {
    title: string;
    body: string;
    icon: string | null;
    group: 'seeker' | 'owner' | null;
};

export type SectionText = { title: string; subtitle: string };

export type HeroSectionData = SectionText & {
    key: 'hero';
    style: 'scene' | 'photos';
    /** Words on the "to let" board. */
    sign: string;
    /** Seconds between slides. */
    interval: number;
    slides: { image: HomeImageData; alt: string }[];
};

export type CategoriesSectionData = SectionText & {
    key: 'categories';
    /** By category slug. */
    images: Partial<Record<string, HomeImageData>>;
};

export type ButtonSectionData = SectionText & { button: string };

export type ItemsSectionData = SectionText & { items: HomeItem[] };

/** Things in the drawn room of the viewing checklist (`HomePage::SPOTS`). */
export type RoomSpot =
    | 'lock'
    | 'power'
    | 'window'
    | 'wall'
    | 'water'
    | 'stove'
    | 'papers';

export type VisitSectionData = ItemsSectionData &
    ButtonSectionData & { key: 'visit'; sign: string };

/** Listings per category within each budget the slider stops at. */
export type BudgetFigures = {
    stops: number[];
    /** Index of the stop the slider starts on. */
    start: number;
    categories: { slug: string; name: string; counts: number[] }[];
};

/** Sections an admin put on a page other than the home page (`SectionFigures::forPlace()`). */
export type ExtraSectionsData = {
    sections: HomeSection[];
    counters: HomeCounter[];
    budget: BudgetFigures | null;
} | null;

/** The film; `video` is the YouTube id an admin chose, or null for the film that ships with the site. */
export type StorySectionData = ButtonSectionData & {
    key: 'story';
    image: HomeImageData;
    video: string | null;
};

/** One visible section, in page order and in the page language (`HomePage::present()`). */
export type HomeSection =
    | HeroSectionData
    | CategoriesSectionData
    | (SectionText & { key: 'featured' | 'latest' | 'areas' | 'stats' })
    | (ItemsSectionData & { key: 'approval'; sign: string })
    | (ButtonSectionData & { key: 'map' | 'budget' })
    | VisitSectionData
    | StorySectionData
    | (ButtonSectionData & { key: 'owner'; image: HomeImageData; sign: string })
    | (ItemsSectionData & { key: 'how' | 'why' | 'faq' });

export type HomeCategory = CategoryTile & {
    subcategories: { id: number; slug: string; name: string; count: number }[];
};

export type PlaceTile = PopularArea & { image: string | null };

export type CounterSource =
    | 'listings'
    | 'owners'
    | 'renters'
    | 'areas'
    | 'verified'
    | 'rented';

export type HomeCounter = {
    source: CounterSource;
    label: string;
    count: number;
};

export type HomePageProps = {
    sections: HomeSection[];
    counters: HomeCounter[];
    budget: BudgetFigures | null;
    categories: HomeCategory[];
    featured: PropertyCardData[];
    latest: PropertyCardData[];
    latestLimit: number;
    popularAreas: PlaceTile[];
    recentAreas: PlaceTile[];
    popularDistricts: PlaceTile[];
    publicTotal: number;
    options: FilterLists;
    seo: SeoData;
};

export type Bilingual = { bn: string; en: string };

export type HomeSectionSummary = {
    key: string;
    name: string;
    title: string;
    visible: boolean;
    customised: boolean;
};

export type EditorItem = {
    title: Bilingual;
    body: Bilingual;
    icon: string | null;
    group: string | null;
};

export type EditorCounter = {
    source: CounterSource;
    label: Bilingual;
    visible: boolean;
};

/** A home page section in the admin editor, always filled (built-in text included). */
export type HomeSectionForm = HomeSectionSummary & {
    content: {
        title: Bilingual;
        subtitle: Bilingual;
        button: Bilingual | null;
        sign: Bilingual | null;
        items: EditorItem[];
    };
    settings: {
        style: 'scene' | 'photos';
        counters: EditorCounter[];
        minimum: number;
        slides: { image: string; alt: Bilingual }[];
        interval: number;
        images: Record<string, string>;
        image: string | null;
        video: string | null;
        limit: number | null;
        mode: 'auto' | 'manual';
        property_ids: number[];
        places: string[] | null;
        start: number;
        ceiling: number;
    };
    item_range: [number, number] | null;
    limit_range: [number, number] | null;
};

export type PickedListing = {
    id: number;
    title: string;
    location: string;
    cover_url: string | null;
    /** False once it is rented, expired or hidden: the home page then skips it. */
    public: boolean;
};
