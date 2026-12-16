import { Form } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Stars } from '@/components/shop/stars';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import { store } from '@/routes/reviews';
import type { OwnReview, Review } from '@/types';

type Props = {
    slug: string;
    rating: number;
    count: number;
    reviews: Review[];
    canReview: boolean;
    ownReview: OwnReview | null;
};

export function ProductReviews({
    slug,
    rating,
    count,
    reviews,
    canReview,
    ownReview,
}: Props) {
    const { t, locale } = useTranslation();

    return (
        <section id="reviews" className="mt-20 scroll-mt-6">
            <h2 className="font-display text-2xl font-bold">
                {t('Customer reviews')}
            </h2>
            {count > 0 ? (
                <p className="mt-3 flex flex-wrap items-center gap-3">
                    <Stars rating={rating} className="size-5" />
                    <strong>{rating.toFixed(1)}</strong>
                    <span className="text-muted-foreground">
                        {t(count === 1 ? ':count review' : ':count reviews', {
                            count,
                        })}
                    </span>
                </p>
            ) : (
                <p className="mt-3 text-muted-foreground">
                    {t('No reviews yet.')}
                </p>
            )}
            <p className="mt-2 text-sm text-muted-foreground">
                {t('Only customers who received this product can review it.')}
            </p>

            {canReview && <ReviewForm slug={slug} ownReview={ownReview} />}

            {reviews.length > 0 && (
                <ul className="mt-6 divide-y border-y">
                    {reviews.map((review) => (
                        <li key={review.id} className="py-5">
                            <p className="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <Stars rating={review.rating} />
                                <span className="font-medium">
                                    {review.author ?? t('Customer')}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {formatDate(review.created_at, locale)}
                                </span>
                            </p>
                            {review.comment && (
                                <p className="mt-2 max-w-prose wrap-anywhere whitespace-pre-line">
                                    {review.comment}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function ReviewForm({
    slug,
    ownReview,
}: {
    slug: string;
    ownReview: OwnReview | null;
}) {
    const { t } = useTranslation();
    const [rating, setRating] = useState(ownReview?.rating ?? 0);

    return (
        <Form
            {...store.form(slug)}
            options={{ preserveScroll: true }}
            className="mt-6 max-w-xl rounded-2xl border p-5"
        >
            {({ processing, errors }) => (
                <>
                    <fieldset>
                        <legend className="font-medium">
                            {t(
                                ownReview
                                    ? 'Change your review'
                                    : 'Your review',
                            )}
                        </legend>
                        <div className="mt-2 flex">
                            {[1, 2, 3, 4, 5].map((star) => (
                                <label
                                    key={star}
                                    className="cursor-pointer rounded-md p-1.5 has-focus-visible:outline-2 has-focus-visible:outline-ring"
                                >
                                    <input
                                        type="radio"
                                        name="rating"
                                        value={star}
                                        required
                                        checked={rating === star}
                                        onChange={() => setRating(star)}
                                        className="sr-only"
                                    />
                                    <span className="sr-only">
                                        {t(':rating out of 5 stars', {
                                            rating: star,
                                        })}
                                    </span>
                                    <Star
                                        aria-hidden="true"
                                        className={cn(
                                            'size-7',
                                            star <= rating
                                                ? 'fill-star text-star'
                                                : 'text-muted-foreground/50',
                                        )}
                                    />
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.rating} />
                    </fieldset>
                    <label htmlFor="comment" className="sr-only">
                        {t('Your comment (optional)')}
                    </label>
                    <textarea
                        id="comment"
                        name="comment"
                        rows={3}
                        maxLength={1000}
                        defaultValue={ownReview?.comment ?? ''}
                        placeholder={t('Your comment (optional)')}
                        className="mt-3 block w-full rounded-lg border bg-background px-4 py-3 text-base outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError className="mt-2" message={errors.comment} />
                    <Button
                        type="submit"
                        disabled={processing}
                        className="mt-3 rounded-full"
                    >
                        {t('Save review')}
                    </Button>
                </>
            )}
        </Form>
    );
}
