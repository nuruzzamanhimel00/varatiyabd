import { Tag } from 'lucide-react';
import { cn } from '@/lib/utils';
import { categoryIcons } from './categoryIcons';

export type CategoryIconProps = {
    /** lucide-react component name stored on the category, e.g. `Building2`. */
    name: string | null | undefined;
    className?: string;
};

/** Decorative category icon with a generic tag as fallback. */
export function CategoryIcon({ name, className }: CategoryIconProps) {
    const Icon = (name ? categoryIcons[name] : undefined) ?? Tag;

    return <Icon aria-hidden="true" className={cn('size-5', className)} />;
}
