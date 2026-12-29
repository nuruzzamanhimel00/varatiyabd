import { useState } from 'react';
import { cn } from '@/lib/utils';
import type { HomeImageData } from '@/types/home';

export type HomeImageProps = {
    image: HomeImageData | undefined;
    alt: string;
    sizes: string;
    width: number;
    height: number;
    /** Above the fold: load at once and first. */
    priority?: boolean;
    className?: string;
};

/**
 * A home page picture that fills its (positioned) box, in the width the screen needs.
 * A missing or broken file leaves the box in plain brand green, never a broken icon.
 */
export function HomeImage({
    image,
    alt,
    sizes,
    width,
    height,
    priority = false,
    className,
}: HomeImageProps) {
    const [failedSrc, setFailedSrc] = useState<string | null>(null);

    if (!image || failedSrc === image.src) {
        return (
            <div
                aria-hidden="true"
                className={cn('absolute inset-0 bg-brand-800', className)}
            />
        );
    }

    return (
        <img
            src={image.src}
            srcSet={image.srcset}
            sizes={sizes}
            alt={alt}
            width={width}
            height={height}
            loading={priority ? 'eager' : 'lazy'}
            fetchPriority={priority ? 'high' : undefined}
            decoding="async"
            onError={() => setFailedSrc(image.src)}
            className={cn('absolute inset-0 size-full object-cover', className)}
        />
    );
}
