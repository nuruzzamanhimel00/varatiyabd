import {
    BedDouble,
    Briefcase,
    Building2,
    DoorOpen,
    House,
    Store,
    Users,
    Warehouse,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { MapMarkerType } from '@/types/map';

/** Icon and colour per listing type; white icons keep at least 4.5:1 on every colour. */
export const MARKER_TYPES: Record<
    MapMarkerType,
    { icon: LucideIcon; color: string }
> = {
    house: { icon: House, color: '#15803d' },
    flat: { icon: Building2, color: '#1d4ed8' },
    room: { icon: DoorOpen, color: '#7e22ce' },
    mess: { icon: BedDouble, color: '#be185d' },
    sublet: { icon: Users, color: '#0f766e' },
    shop: { icon: Store, color: '#b45309' },
    office: { icon: Briefcase, color: '#334155' },
    warehouse: { icon: Warehouse, color: '#92400e' },
};
