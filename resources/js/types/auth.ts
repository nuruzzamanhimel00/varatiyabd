/** Shared Inertia props contract. The PHP side (HandleInertiaRequests) must match this exactly. */

export type UserRole = 'admin' | 'seller' | 'buyer';

export type UserStatus =
    | 'pending'
    | 'approved'
    | 'rejected'
    | 'suspended'
    | 'blocked';

export type SharedUser = {
    id: number;
    name: string;
    email: string;
    roles: UserRole[];
    status: UserStatus;
    avatar_url: string | null;
};

export type Auth = {
    user: SharedUser | null;
};
