import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { Artwork } from '@/types';

const ink = '#232752';
const pale = '#fbfaff';

/** Simple drawings for products without photos. */
function shapes(color: string): Record<Artwork, ReactNode> {
    return {
        bottle: (
            <>
                <rect x="84" y="34" width="32" height="26" rx="4" fill={ink} />
                <rect
                    x="66"
                    y="58"
                    width="68"
                    height="112"
                    rx="16"
                    fill={color}
                />
                <rect x="66" y="98" width="68" height="44" fill={pale} />
                <path d="M80 114h40M80 126h24" stroke={ink} strokeWidth="4" />
            </>
        ),
        dropper: (
            <>
                <rect x="89" y="22" width="22" height="34" rx="11" fill={ink} />
                <rect x="82" y="52" width="36" height="20" rx="3" fill={ink} />
                <rect
                    x="64"
                    y="72"
                    width="72"
                    height="98"
                    rx="14"
                    fill={color}
                />
                <path d="M100 72v62" stroke={pale} strokeWidth="6" />
                <path
                    d="M100 132c9 11 11 14 11 19a11 11 0 0 1-22 0c0-5 2-8 11-19Z"
                    fill={pale}
                />
            </>
        ),
        tube: (
            <>
                <path d="M62 30h76l-10 112H72Z" fill={color} />
                <path d="M62 30h76l-1 12H63Z" fill={ink} opacity=".25" />
                <rect x="76" y="142" width="48" height="28" rx="5" fill={ink} />
                <circle cx="100" cy="88" r="17" fill={pale} />
            </>
        ),
        jar: (
            <>
                <rect x="50" y="60" width="100" height="32" rx="7" fill={ink} />
                <path
                    d="M54 92h92v52a22 22 0 0 1-22 22H76a22 22 0 0 1-22-22Z"
                    fill={color}
                />
                <rect x="54" y="108" width="92" height="30" fill={pale} />
                <path d="M76 123h48" stroke={ink} strokeWidth="4" />
            </>
        ),
        compact: (
            <>
                <circle cx="100" cy="74" r="46" fill={ink} />
                <circle cx="100" cy="74" r="35" fill={pale} />
                <path
                    d="M80 86 112 54M96 92l22-22"
                    stroke={ink}
                    strokeWidth="4"
                    opacity=".2"
                />
                <ellipse cx="100" cy="142" rx="56" ry="28" fill={ink} />
                <ellipse cx="100" cy="137" rx="44" ry="19" fill={color} />
            </>
        ),
        lipstick: (
            <>
                <path d="M84 84V50c0-12 14-20 32-24v58Z" fill={color} />
                <rect x="79" y="82" width="42" height="28" fill={pale} />
                <rect x="72" y="108" width="56" height="62" rx="5" fill={ink} />
            </>
        ),
        brush: (
            <g transform="rotate(32 100 100)">
                <path
                    d="M78 66c0-22 10-38 22-46 12 8 22 24 22 46Z"
                    fill={color}
                />
                <rect x="82" y="64" width="36" height="26" rx="3" fill={pale} />
                <path d="M84 90h32l-8 88a8 8 0 0 1-16 0Z" fill={ink} />
            </g>
        ),
        pouch: (
            <>
                <path
                    d="M46 74h108l10 78a16 16 0 0 1-16 18H52a16 16 0 0 1-16-18Z"
                    fill={color}
                />
                <path
                    d="M46 74h108"
                    stroke={ink}
                    strokeWidth="9"
                    strokeLinecap="round"
                />
                <path
                    d="M134 76v24"
                    stroke={ink}
                    strokeWidth="6"
                    strokeLinecap="round"
                />
                <path
                    d="M92 104c2 14 6 18 20 21-14 3-18 7-20 21-2-14-6-18-20-21 14-3 18-7 20-21Z"
                    fill={pale}
                />
            </>
        ),
    };
}

type Props = {
    artwork: Artwork;
    color: string;
    /** The first one replaces the drawing. */
    photos?: string[];
    alt?: string;
    className?: string;
};

export function ProductArt({
    artwork,
    color,
    photos = [],
    alt = '',
    className,
}: Props) {
    if (photos[0]) {
        return (
            <img
                src={photos[0]}
                alt={alt}
                loading="lazy"
                className={cn('w-full object-cover', className)}
            />
        );
    }

    return (
        <div
            aria-hidden="true"
            className={cn('flex items-center justify-center', className)}
            style={{
                backgroundColor: `color-mix(in oklab, ${color} 26%, white)`,
            }}
        >
            <svg viewBox="0 0 200 200" className="size-[78%]">
                {shapes(color)[artwork]}
            </svg>
        </div>
    );
}
