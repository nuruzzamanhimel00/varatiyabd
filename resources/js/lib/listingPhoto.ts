const NAME = 'listing-photo';

/** The last pressed card: where it leads and the photo it shows. */
let pressed: { path: string; src: string } | null = null;

/**
 * Marks the photo of the pressed card as the one that grows into the gallery. A name may be on
 * one element only, so any other picture that has it gives it up first.
 */
export function markListingPhoto(link: Element): void {
    document
        .querySelectorAll<HTMLElement>('[data-listing-photo]')
        .forEach((image) => {
            image.style.viewTransitionName = 'none';
        });

    const photo = link
        .closest('article')
        ?.querySelector<HTMLImageElement>('img[data-listing-photo]');

    pressed =
        photo && link instanceof HTMLAnchorElement
            ? { path: link.pathname, src: photo.currentSrc }
            : null;

    if (photo) {
        photo.style.viewTransitionName = NAME;
    }
}

/**
 * Style of the gallery picture a card's photo grows into. The card's own photo lies behind it
 * until the large one has loaded, so it never grows into an empty box.
 */
export function listingPhotoStyle(url: string) {
    const src = pressed?.path === url.split('?')[0] ? pressed.src : null;

    return {
        viewTransitionName: NAME,
        ...(src && {
            backgroundImage: `url("${encodeURI(decodeURI(src))}")`,
            backgroundSize: 'cover',
            backgroundPosition: 'center',
        }),
    };
}
