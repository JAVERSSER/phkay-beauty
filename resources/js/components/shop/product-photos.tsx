import { useState } from 'react';
import { ProductArt } from '@/components/shop/product-art';
import { cn } from '@/lib/utils';
import type { Artwork } from '@/types';

type Props = {
    photos: string[];
    /** Drawn when the product has no photos. */
    artwork: Artwork;
    color: string;
    alt?: string;
    className?: string;
};

/**
 * The photos of a product. With a mouse, the second one appears on hover. On
 * touch screens, where hover does not exist, customers swipe to it.
 */
export function ProductPhotos({
    photos,
    artwork,
    color,
    alt = '',
    className,
}: Props) {
    const [current, setCurrent] = useState(0);

    if (photos.length < 2) {
        return (
            <ProductArt
                photos={photos}
                artwork={artwork}
                color={color}
                alt={alt}
                className={className}
            />
        );
    }

    return (
        <div
            className={cn(
                'group/photos relative overflow-hidden bg-muted',
                className,
            )}
        >
            <div
                className="flex size-full snap-x snap-mandatory [scrollbar-width:none] overflow-x-auto overscroll-x-contain pointer-fine:overflow-hidden"
                onScroll={({ currentTarget }) =>
                    setCurrent(
                        Math.round(
                            currentTarget.scrollLeft /
                                currentTarget.clientWidth,
                        ),
                    )
                }
            >
                {photos.map((url, position) => (
                    <img
                        key={url}
                        src={url}
                        // Both show the same product, so it is read out once.
                        alt={position === 0 ? alt : ''}
                        loading="lazy"
                        draggable={false}
                        className={cn(
                            'size-full shrink-0 snap-center object-cover',
                            position > 0 &&
                                'motion-reduce:transition-none pointer-fine:absolute pointer-fine:inset-0 pointer-fine:opacity-0 pointer-fine:transition-opacity pointer-fine:duration-300 pointer-fine:group-hover/photos:opacity-100',
                        )}
                    />
                ))}
            </div>
            <div
                aria-hidden="true"
                className="pointer-events-none absolute bottom-2.5 left-1/2 flex -translate-x-1/2 gap-1.5 rounded-full bg-black/35 px-2 py-1.5 pointer-fine:hidden"
            >
                {photos.map((url, position) => (
                    <span
                        key={url}
                        className={cn(
                            'size-1.5 rounded-full bg-white',
                            position !== current && 'opacity-45',
                        )}
                    />
                ))}
            </div>
        </div>
    );
}
