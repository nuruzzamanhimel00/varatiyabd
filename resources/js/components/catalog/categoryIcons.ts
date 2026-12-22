import {
    BedDouble,
    BedSingle,
    Boxes,
    Briefcase,
    Building,
    Building2,
    Car,
    DoorOpen,
    Factory,
    House,
    Landmark,
    Laptop,
    Package,
    Presentation,
    ShoppingBag,
    Store,
    Tag,
    Users,
    UtensilsCrossed,
    Warehouse,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

/**
 * Icons an admin can give a category. The database stores the lucide-react
 * component name; only these are bundled (no full icon set import).
 */
export const categoryIcons: Record<string, LucideIcon> = {
    BedDouble,
    BedSingle,
    Boxes,
    Briefcase,
    Building,
    Building2,
    Car,
    DoorOpen,
    Factory,
    House,
    Landmark,
    Laptop,
    Package,
    Presentation,
    ShoppingBag,
    Store,
    Tag,
    Users,
    UtensilsCrossed,
    Warehouse,
};

export const categoryIconNames = Object.keys(categoryIcons);
