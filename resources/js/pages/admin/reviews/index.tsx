import { Head, Link, router } from '@inertiajs/react';
import { Pagination } from '@/components/pagination';
import { Stars } from '@/components/shop/stars';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { destroy, index } from '@/routes/admin/reviews';
import { show } from '@/routes/products';
import type { Paginated, Review } from '@/types';

type Row = Omit<Review, 'author'> & {
    customer: string | null;
    product: { name: string; slug: string } | null;
};

export default function AdminReviews({ reviews }: { reviews: Paginated<Row> }) {
    const remove = (review: Row) => {
        if (window.confirm('Delete this review? This cannot be undone.')) {
            router.delete(destroy(review.id), { preserveScroll: true });
        }
    };

    return (
        <div className="max-w-4xl p-4 md:p-6">
            <Head title="Reviews" />
            <h1 className="font-display text-2xl font-bold">Reviews</h1>
            {reviews.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    No reviews yet.
                </p>
            ) : (
                <ul className="mt-6 divide-y border-y">
                    {reviews.data.map((review) => (
                        <li key={review.id} className="flex gap-4 py-4">
                            <div className="min-w-0 flex-1">
                                <p className="flex flex-wrap items-center gap-x-3">
                                    <Stars rating={review.rating} />
                                    {review.product && (
                                        <Link
                                            href={show(review.product.slug)}
                                            className="font-medium hover:underline"
                                        >
                                            {review.product.name}
                                        </Link>
                                    )}
                                </p>
                                {review.comment && (
                                    <p className="mt-2 wrap-anywhere whitespace-pre-line">
                                        {review.comment}
                                    </p>
                                )}
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {review.customer},{' '}
                                    {formatDate(review.created_at)}
                                </p>
                            </div>
                            <Button
                                variant="outline"
                                onClick={() => remove(review)}
                            >
                                Delete
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={reviews} />
        </div>
    );
}

AdminReviews.layout = { breadcrumbs: [{ title: 'Reviews', href: index() }] };
