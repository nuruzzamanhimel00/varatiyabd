import {
    BadgeCheck,
    Bell,
    Building2,
    Clock,
    Heart,
    House,
    MapPinned,
    Phone,
    Search,
    ShieldCheck,
    Star,
    Users,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

/** Icons an admin can choose for the reasons list; the names match `HomePage::ICONS`. */
const icons: Record<string, LucideIcon> = {
    map: MapPinned,
    phone: Phone,
    shield: ShieldCheck,
    building: Building2,
    home: House,
    search: Search,
    wallet: Wallet,
    clock: Clock,
    heart: Heart,
    users: Users,
    star: Star,
    bell: Bell,
};

export function homeIcon(name: string | null): LucideIcon {
    return (name ? icons[name] : undefined) ?? BadgeCheck;
}
