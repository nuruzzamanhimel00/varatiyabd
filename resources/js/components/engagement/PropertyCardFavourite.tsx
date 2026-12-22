import { useAuth } from '@/hooks/useAuth';
import type { PropertyCardData } from '@/types/property';
import { FavouriteToggle } from './FavouriteToggle';
import { useSyncedFavourite } from './favouriteSync';

export type PropertyCardFavouriteProps = {
    property: Pick<PropertyCardData, 'id' | 'title' | 'favourited'>;
    className?: string;
};

/**
 * The heart for `PropertyCard`'s `actions` slot: `actions={<PropertyCardFavourite property={p} />}`.
 * Guests get the "log in, then come back" behaviour of `FavouriteToggle`.
 * Signed-in accounts that are not approved yet see nothing (the backend
 * would refuse them anyway). Initial state comes from the card data, which
 * the server builds with a single query per page.
 */
export function PropertyCardFavourite({
    property,
    className,
}: PropertyCardFavouriteProps) {
    const { user } = useAuth();
    const [favourited, setFavourited] = useSyncedFavourite(
        property.id,
        property.favourited ?? false,
    );

    if (user !== null && user.status !== 'approved') {
        return null;
    }

    return (
        <FavouriteToggle
            propertyId={property.id}
            propertyTitle={property.title}
            initialFavourited={favourited}
            onChange={setFavourited}
            className={className}
        />
    );
}
