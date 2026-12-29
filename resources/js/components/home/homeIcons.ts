import {
    AppWindow,
    BadgeCheck,
    Bell,
    BrickWall,
    Building2,
    Clock,
    Droplets,
    FileText,
    Flame,
    Heart,
    House,
    Lightbulb,
    LockKeyhole,
    MapPinned,
    Phone,
    Search,
    ShieldCheck,
    Star,
    Users,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

/** Icons an admin can choose in a list; the names match `HomePage::ICONS`. */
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
    // Things in the room of the viewing checklist (`HomePage::SPOTS`).
    lock: LockKeyhole,
    power: Lightbulb,
    window: AppWindow,
    wall: BrickWall,
    water: Droplets,
    stove: Flame,
    papers: FileText,
};

export function homeIcon(name: string | null): LucideIcon {
    return (name ? icons[name] : undefined) ?? BadgeCheck;
}
