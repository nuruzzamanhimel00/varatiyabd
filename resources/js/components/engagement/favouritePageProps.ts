import { router } from '@inertiajs/react';

type Json = unknown;

function isRecord(value: Json): value is Record<string, Json> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

/**
 * Returns `value` with every listing card (`{ id, favourited }`) of this
 * property set to `favourited`, plus the details page's `engagement.favourited`
 * when `property.id` matches. Unchanged branches keep their identity.
 */
export function patchFavourite(
    value: Json,
    propertyId: number,
    favourited: boolean,
    depth = 0,
): Json {
    if (depth > 8) {
        return value;
    }

    if (Array.isArray(value)) {
        let changed = false;
        const next = value.map((item) => {
            const patched = patchFavourite(
                item,
                propertyId,
                favourited,
                depth + 1,
            );
            changed ||= patched !== item;

            return patched;
        });

        return changed ? next : value;
    }

    if (!isRecord(value)) {
        return value;
    }

    let changed = false;
    const next: Record<string, Json> = {};

    for (const [key, item] of Object.entries(value)) {
        let patched = patchFavourite(item, propertyId, favourited, depth + 1);

        if (
            key === 'favourited' &&
            typeof item === 'boolean' &&
            value.id === propertyId
        ) {
            patched = favourited;
        }

        changed ||= patched !== item;
        next[key] = patched;
    }

    if (
        depth === 0 &&
        isRecord(value.property) &&
        value.property.id === propertyId &&
        isRecord(value.engagement) &&
        value.engagement.favourited !== favourited
    ) {
        next.engagement = { ...value.engagement, favourited };
        changed = true;
    }

    return changed ? next : value;
}

/**
 * Write a confirmed favourite state into the current Inertia page props
 * (history entry replaced, no request), so Back / Forward restore the state the
 * user left instead of the one the page was first loaded with.
 */
export function syncFavouriteIntoPage(
    currentProps: Record<string, unknown>,
    propertyId: number,
    favourited: boolean,
): void {
    if (patchFavourite(currentProps, propertyId, favourited) === currentProps) {
        return;
    }

    router.replace({
        preserveScroll: true,
        preserveState: true,
        props: (props) =>
            patchFavourite(props, propertyId, favourited) as typeof props,
    });
}
