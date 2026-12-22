import { router, useHttp, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { FavouriteButton } from '@/components/property/FavouriteButton';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { authNav } from '@/lib/nav';
import { toggle } from '@/routes/favourites';
import {
    recalledFavourite,
    rememberFavourite,
    syncFavouriteIntoPage,
} from './favouritePageProps';
import { useLocalizedUrl } from './useLocalizedUrl';

export type FavouriteToggleProps = {
    propertyId: number;
    /** Used in the accessible name ("Favourite: <title>"). */
    propertyTitle: string;
    /** Whether the signed-in user already saved this listing. */
    initialFavourited: boolean;
    /** Called with the confirmed state after the server answers. */
    onChange?: (favourited: boolean) => void;
    className?: string;
};

type ToggleResponse = { favourited: boolean };

/**
 * Heart button wired to `favourites.toggle`.
 * Optimistic: the heart flips at once and rolls back if the request fails.
 * Sends the DESIRED state, so double taps and retries are idempotent.
 * Guests are sent to the login page and return here afterwards.
 * Drop it into `PropertyCard`'s `actions` slot.
 */
export function FavouriteToggle({
    propertyId,
    propertyTitle,
    initialFavourited,
    onChange,
    className,
}: FavouriteToggleProps) {
    const t = useT();
    const { isGuest, user } = useAuth();
    const { url, props: pageProps } = usePage();
    const localize = useLocalizedUrl();
    const userId = user?.id ?? null;
    // A page restored by Back may carry a state older than the last toggle.
    const serverValue =
        recalledFavourite(userId, propertyId) ?? initialFavourited;
    const [favourited, setFavourited] = useState(serverValue);
    const [seenInitial, setSeenInitial] = useState(serverValue);

    // Follow the server value when the parent hands in a new one (a refreshed
    // list, or the same listing toggled elsewhere on the page).
    if (seenInitial !== serverValue) {
        setSeenInitial(serverValue);
        setFavourited(serverValue);
    }

    const [message, setMessage] = useState('');
    const http = useHttp<{ favourited: boolean }, ToggleResponse>({
        favourited: initialFavourited,
    });

    const toggleFavourite = () => {
        if (http.processing) {
            return;
        }

        if (isGuest) {
            router.visit(
                localize(
                    `${authNav.login}?redirect=${encodeURIComponent(url)}`,
                ),
            );

            return;
        }

        const previous = favourited;
        const desired = !previous;

        setFavourited(desired);
        setMessage('');
        http.transform(() => ({ favourited: desired }));

        const rollback = () => {
            setFavourited(previous);
            setMessage(t('engagement.favourite.error'));
        };

        http.post(localize(toggle(propertyId).url))
            .then((response) => {
                if (response === undefined) {
                    rollback();

                    return;
                }

                setFavourited(response.favourited);
                setMessage(
                    t(
                        response.favourited
                            ? 'engagement.favourite.added'
                            : 'engagement.favourite.removed',
                    ),
                );
                rememberFavourite(userId, propertyId, response.favourited);
                syncFavouriteIntoPage(
                    pageProps,
                    propertyId,
                    response.favourited,
                );
                onChange?.(response.favourited);
            })
            .catch(rollback);
    };

    return (
        <>
            <FavouriteButton
                pressed={favourited}
                propertyTitle={propertyTitle}
                aria-disabled={http.processing || undefined}
                onClick={toggleFavourite}
                className={className}
            />
            {message ? (
                <span role="status" className="sr-only">
                    {message}
                </span>
            ) : null}
        </>
    );
}
