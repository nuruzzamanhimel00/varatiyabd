import {
    ArrowUp,
    ArrowUpLeft,
    ArrowUpRight,
    CircleDot,
    CornerUpLeft,
    CornerUpRight,
    MapPin,
    RefreshCw,
    Undo2,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { RouteTurn } from '@/types/map';

const ICONS: Record<RouteTurn, LucideIcon> = {
    depart: CircleDot,
    straight: ArrowUp,
    left: CornerUpLeft,
    right: CornerUpRight,
    slight_left: ArrowUpLeft,
    slight_right: ArrowUpRight,
    sharp_left: CornerUpLeft,
    sharp_right: CornerUpRight,
    uturn: Undo2,
    roundabout: RefreshCw,
    arrive: MapPin,
};

export function TurnIcon({
    turn,
    className,
}: {
    turn: RouteTurn;
    className?: string;
}) {
    const Icon = ICONS[turn];

    return <Icon aria-hidden="true" className={className} />;
}
