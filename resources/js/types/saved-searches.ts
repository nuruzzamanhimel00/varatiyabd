import type { SearchFilters, SelectedFilters } from './discovery';

export type SavedSearchSource = 'list' | 'map';

/** One row of the saved searches dashboard (`SavedSearchController::index`). */
export type SavedSearchRow = {
    id: number;
    name: string;
    source: SavedSearchSource;
    notify: boolean;
    filters: SearchFilters;
    selected: SelectedFilters;
    /** Root-relative URL that reproduces the search (the link adds `/en`). */
    open_url: string;
    last_notified_at: string | null;
    created_at: string | null;
};
