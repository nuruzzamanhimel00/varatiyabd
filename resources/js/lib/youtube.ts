export const youTubeLink = (id: string): string =>
    `https://www.youtube.com/watch?v=${id}`;

/** Address of the player. It is only loaded after a press, so it may start at once. */
export const youTubePlayer = (id: string, locale: string): string =>
    `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&playsinline=1&hl=${locale}`;
