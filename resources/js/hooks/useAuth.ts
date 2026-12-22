import { usePage } from '@inertiajs/react';
import type { SharedUser, UserRole } from '@/types/auth';

export type UseAuth = {
    user: SharedUser | null;
    isGuest: boolean;
    hasRole: (role: UserRole) => boolean;
};

/**
 * Convenience over `usePage().props.auth`. Role checks are cosmetic only
 * (hiding links); every permission is enforced on the backend.
 */
export function useAuth(): UseAuth {
    const { auth } = usePage().props;
    const user = auth.user;

    return {
        user,
        isGuest: user === null,
        hasRole: (role) => user?.roles.includes(role) ?? false,
    };
}
