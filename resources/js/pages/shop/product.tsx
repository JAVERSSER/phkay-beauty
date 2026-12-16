import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { ProductPhotos } from '@/components/shop/product-photos';
import { ProductGrid } from '@/components/shop/product-card';
import { ProductReviews } from '@/components/shop/product-reviews';
import {
    DiscountBadge,
    SalePrice,
    discountPercent,
} from '@/components/shop/sale-price';
import { Stars } from '@/components/shop/stars';
import { QuantityInput } from '@/components/shop/quantity-input';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { routineNames } from '@/lib/routine';
import { cn } from '@/lib/utils';
import { routine } from '@/routes';
import { index } from '@/routes/products';
import type { Translate } from '@/hooks/use-translation';
import type {
    OwnReview,
    ProductCardData,
    ProductDetail,
    Review,
} from '@/types';
import { useCart } from '@/hooks/use-cart';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    product: ProductDetail;
    related: ProductCardData[];
    rating: number;
    reviewsCount: number;
    reviews: Review[];
    canReview: boolean;
    ownReview: OwnReview | null;
};

function stockText(stock: number, t: Translate): string {
    if (stock === 0) {
        return t('Sold out');
    }

    return stock <= 10
        ? t('Only :count left', { count: stock })
        : t('In stock');
}

export default function Product(props: Props) {
    // The key resets the chosen option when moving to another product.
    return <ProductView key={props.product.id} {...props} />;
}

function ProductView({
    product,
    related,
    rating,
    reviewsCount,
    reviews,
    canReview,
    ownReview,
}: Props) {
    const { t } = useTranslation();
    const { category, variants } = product;
    const [selectedId, setSelectedId] = useState(
        () => (variants.find(({ stock }) => stock > 0) ?? variants[0])?.id,
    );
    const selected = variants.find(({ id }) => id === selectedId);
    const { quantities, setQuantity } = useCart();

    const addToCart = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!selected) {
            return;
        }

        const added = Number(new FormData(event.currentTarget).get('quantity'));
        const quantity = (quantities[selected.id] ?? 0) + added;

        if (quantity > selected.stock) {
            toast.error(
                t('Only :count left in stock.', { count: selected.stock }),
            );

            return;
        }

        setQuantity(selected.id, quantity);
    };

    return (
        <div className="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
            <Head title={product.name} />

            <nav aria-label={t('Breadcrumb')} className="text-sm">
                <Link href={index()} className="hover:underline">
                    {t('Shop')}
                </Link>
                <span className="mx-2 text-muted-foreground">/</span>
                <Link
                    href={index({ query: { category: category.slug } })}
                    className="hover:underline"
                >
                    {category.name}
                </Link>
            </nav>

            <div className="mt-6 grid gap-8 md:grid-cols-2 md:gap-14">
                <ProductPhotos
                    artwork={product.artwork}
                    photos={product.photos}
                    alt={product.name}
                    color={selected?.color ?? product.color}
                    className="aspect-square rounded-3xl"
                />

                <div className="md:py-6">
                    <h1 className="font-display text-4xl font-bold text-balance">
                        {product.name}
                    </h1>
                    {reviewsCount > 0 && (
                        <a
                            href="#reviews"
                            className="mt-3 inline-flex items-center gap-2 text-sm hover:underline"
                        >
                            <Stars rating={rating} />
                            {rating.toFixed(1)} ({reviewsCount})
                        </a>
                    )}
                    {selected ? (
                        <p
                            aria-live="polite"
                            className="mt-4 flex items-baseline gap-4"
                        >
                            <span className="text-2xl font-semibold">
                                <SalePrice variant={selected} />
                            </span>
                            {discountPercent(selected) > 0 && (
                                <DiscountBadge
                                    percent={discountPercent(selected)}
                                />
                            )}
                            <span className="text-sm text-muted-foreground">
                                {stockText(selected.stock, t)}
                            </span>
                        </p>
                    ) : (
                        <p className="mt-4 text-muted-foreground">
                            {t('Not available right now')}
                        </p>
                    )}

                    <p className="mt-6 max-w-prose leading-relaxed">
                        {product.description}
                    </p>
                    {product.routine_step && (
                        <p className="mt-4 text-sm">
                            <Link
                                href={`${routine.url()}#step-${product.routine_step}`}
                                className="font-medium underline underline-offset-4"
                            >
                                {t('Step :number', {
                                    number: product.routine_step,
                                })}
                                : {t(routineNames[product.routine_step])}
                            </Link>
                        </p>
                    )}

                    {variants.length > 0 && (
                        <fieldset className="mt-8">
                            <legend className="text-sm font-medium">
                                {t('Choose an option')}
                            </legend>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {variants.map((variant) => (
                                    <label
                                        key={variant.id}
                                        className={cn(
                                            'flex cursor-pointer items-center gap-2 rounded-full border px-4 py-2 text-sm has-checked:border-primary has-checked:ring-1 has-checked:ring-primary has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-ring',
                                            variant.stock === 0 &&
                                                'text-muted-foreground line-through',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            name="variant"
                                            className="sr-only"
                                            checked={variant.id === selectedId}
                                            onChange={() =>
                                                setSelectedId(variant.id)
                                            }
                                        />
                                        {variant.color && (
                                            <span
                                                className="size-5 rounded-full border"
                                                style={{
                                                    backgroundColor:
                                                        variant.color,
                                                }}
                                            />
                                        )}
                                        {variant.name}
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                    )}

                    {selected && selected.stock > 0 && (
                        <form
                            key={selected.id}
                            onSubmit={addToCart}
                            className="mt-8 flex flex-wrap items-end gap-3"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="quantity">
                                    {t('Quantity')}
                                </Label>
                                <QuantityInput
                                    id="quantity"
                                    name="quantity"
                                    max={selected.stock}
                                />
                            </div>
                            <Button
                                type="submit"
                                className="h-11 min-w-36 flex-1 rounded-full sm:max-w-60"
                            >
                                {t('Add to cart')}
                            </Button>
                        </form>
                    )}
                </div>
            </div>

            <ProductReviews
                slug={product.slug}
                rating={rating}
                count={reviewsCount}
                reviews={reviews}
                canReview={canReview}
                ownReview={ownReview}
            />

            {related.length > 0 && (
                <section className="mt-20">
                    <h2 className="mb-6 font-display text-2xl font-bold">
                        {t('More in :category', { category: category.name })}
                    </h2>
                    <ProductGrid products={related} />
                </section>
            )}
        </div>
    );
}
