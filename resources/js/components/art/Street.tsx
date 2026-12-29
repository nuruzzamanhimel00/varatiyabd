import { cn } from '@/lib/utils';
import { Building, buildingWidth } from './Building';
import type { BuildingKind } from './Building';

/** Building that stands for a main category; others get an ordinary house. */
export function buildingForCategory(slug: string): BuildingKind {
    return (
        (
            {
                residential: 'flat',
                commercial: 'shop',
                office: 'office',
                industrial: 'warehouse',
            } as Record<string, BuildingKind>
        )[slug] ?? 'house'
    );
}

const ROW: BuildingKind[] = [
    'house',
    'flat',
    'shop',
    'tower',
    'mess',
    'office',
    'warehouse',
];

/** A decorative row of buildings that rise one after another; `lead` puts one kind in front twice. */
export function Street({
    lead,
    className,
}: {
    lead?: BuildingKind;
    className?: string;
}) {
    const row: BuildingKind[] = lead
        ? [lead, 'house', lead, 'tower', lead]
        : ROW;

    return (
        <div
            aria-hidden="true"
            className={cn('flex items-end gap-1 overflow-hidden', className)}
        >
            {row.map((kind, index) => (
                <span
                    key={index}
                    className="block min-w-0 animate-rise"
                    style={{
                        flex: `${buildingWidth(kind)} 1 0`,
                        animationDelay: `${index * 80}ms`,
                    }}
                >
                    <Building kind={kind} delay={index * 80} />
                </span>
            ))}
        </div>
    );
}
