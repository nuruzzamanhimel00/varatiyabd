import { useState } from 'react';
import { cn } from '@/lib/utils';

export type AvatarProps = {
    name: string;
    src?: string | null;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
};

const sizes = {
    sm: 'size-8 text-sm',
    md: 'size-10 text-base',
    lg: 'size-14 text-xl',
} as const;

function initials(name: string): string {
    const parts = name.trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) {
        return '?';
    }

    const first = Array.from(parts[0])[0] ?? '?';
    const second = parts.length > 1 ? (Array.from(parts[parts.length - 1])[0] ?? '') : '';

    return `${first}${second}`.toUpperCase();
}

/**
 * Round user picture. Falls back to initials on missing/broken images.
 * Decorative (`alt=""`) because the user's name is always rendered next to it.
 */
export function Avatar({ name, src, size = 'md', className }: AvatarProps) {
    const [failed, setFailed] = useState(false);

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-100 font-semibold text-brand-800',
                sizes[size],
                className,
            )}
        >
            {src && !failed ? (
                <img
                    src={src}
                    alt=""
                    width={56}
                    height={56}
                    loading="lazy"
                    onError={() => setFailed(true)}
                    className="size-full object-cover"
                />
            ) : (
                <span aria-hidden="true">{initials(name)}</span>
            )}
        </span>
    );
}
