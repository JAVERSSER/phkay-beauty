import { Star } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** Five stars, filled up to the rounded rating. */
export function Stars({
    rating,
    className,
}: {
    rating: number;
    className?: string;
}) {
    const { t } = useTranslation();

    return (
        <span
            role="img"
            aria-label={t(':rating out of 5 stars', { rating })}
            className="inline-flex gap-0.5"
        >
            {[1, 2, 3, 4, 5].map((star) => (
                <Star
                    key={star}
                    aria-hidden="true"
                    className={cn(
                        'size-4',
                        star <= Math.round(rating)
                            ? 'fill-star text-star'
                            : 'text-muted-foreground/40',
                        className,
                    )}
                />
            ))}
        </span>
    );
}
