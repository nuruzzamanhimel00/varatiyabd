/** Shape of the `links` array produced by Laravel's LengthAwarePaginator. */
export type PaginatorLink = {
    url: string | null;
    label: string;
    active: boolean;
};
