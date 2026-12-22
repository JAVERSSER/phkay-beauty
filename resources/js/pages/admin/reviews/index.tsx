import { Head, Link, router } from '@inertiajs/react';
import { Pagination } from '@/components/pagination';
import { ProductArt } from '@/components/shop/product-art';
import { Stars } from '@/components/shop/stars';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { destroy, index } from '@/routes/admin/reviews';
import { show } from '@/routes/products';
import type { Artwork, Paginated, Review } from '@/types';

type Row = Omit<Review, 'author'> & {
    customer: string | null;
    product: { name: string; slug: string } | null;
};

type TopProduct = {
    id: number;
    name: string;
    slug: string;
    artwork: Artwork;
    color: string;
    photos: string[];
    sold: number;
    rating: number | null;
    reviews: number;
};

const PERIODS = [
    { value: '7', label: '7 days' },
    { value: '30', label: '30 days' },
    { value: 'all', label: 'All time' },
];

function TopProducts({
    products,
    period,
}: {
    products: TopProduct[];
    period: string;
}) {
    const most = products[0]?.sold ?? 0;

    return (
        <section className="mt-6 rounded-lg border p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="font-semibold">Top products</h2>
                <nav className="flex gap-1 text-sm">
                    {PERIODS.map(({ value, label }) => (
                        <Link
                            key={value}
                            href={index({ query: { period: value } })}
                            preserveScroll
                            className={
                                'rounded-md px-2.5 py-1 ' +
                                (value === period
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:bg-muted')
                            }
                        >
                            {label}
                        </Link>
                    ))}
                </nav>
            </div>
            {products.length === 0 ? (
                <p className="py-8 text-center text-sm text-muted-foreground">
                    No orders in this period.
                </p>
            ) : (
                <ol className="mt-3 space-y-3">
                    {products.map((product, i) => {
                        const poor =
                            product.rating !== null && product.rating < 3.5;

                        return (
                            <li
                                key={product.id}
                                className="flex items-center gap-3"
                            >
                                <span className="w-6 text-center text-sm font-semibold text-muted-foreground tabular-nums">
                                    {i + 1}
                                </span>
                                <ProductArt
                                    artwork={product.artwork}
                                    photos={product.photos}
                                    color={product.color}
                                    className="size-11 shrink-0 rounded-lg"
                                />
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-baseline justify-between gap-3">
                                        <Link
                                            href={show(product.slug)}
                                            className="truncate font-medium hover:underline"
                                        >
                                            {product.name}
                                        </Link>
                                        <span className="shrink-0 text-sm tabular-nums">
                                            {product.sold} sold
                                        </span>
                                    </div>
                                    <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-muted">
                                        <div
                                            className="h-full rounded-full bg-primary"
                                            style={{
                                                width: `${(product.sold / most) * 100}%`,
                                            }}
                                        />
                                    </div>
                                    <p
                                        className={
                                            'mt-1 text-xs ' +
                                            (poor
                                                ? 'font-medium text-destructive'
                                                : 'text-muted-foreground')
                                        }
                                    >
                                        {product.rating === null
                                            ? 'No reviews yet'
                                            : `★ ${product.rating.toFixed(1)} from ${product.reviews} ${product.reviews === 1 ? 'review' : 'reviews'}${poor ? ' · low rating' : ''}`}
                                    </p>
                                </div>
                            </li>
                        );
                    })}
                </ol>
            )}
        </section>
    );
}

export default function AdminReviews({
    reviews,
    topProducts,
    period,
}: {
    reviews: Paginated<Row>;
    topProducts: TopProduct[];
    period: string;
}) {
    const remove = (review: Row) => {
        if (window.confirm('Delete this review? This cannot be undone.')) {
            router.delete(destroy(review.id), { preserveScroll: true });
        }
    };

    return (
        <div className="max-w-4xl p-4 md:p-6">
            <Head title="Reviews" />
            <h1 className="font-display text-2xl font-bold">Reviews</h1>
            <TopProducts products={topProducts} period={period} />
            <h2 className="mt-8 font-semibold">All reviews</h2>
            {reviews.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    No reviews yet.
                </p>
            ) : (
                <ul className="mt-2 divide-y border-y">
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
