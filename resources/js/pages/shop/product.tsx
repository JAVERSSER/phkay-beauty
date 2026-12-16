import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { ProductArt } from '@/components/shop/product-art';
import { ProductGrid } from '@/components/shop/product-card';
import { QuantityInput } from '@/components/shop/quantity-input';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { store } from '@/routes/cart';
import { index } from '@/routes/products';
import type { Translate } from '@/hooks/use-translation';
import type { ProductCardData, ProductDetail } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    product: ProductDetail;
    related: ProductCardData[];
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

function ProductView({ product, related }: Props) {
    const { t } = useTranslation();
    const { category, variants } = product;
    const [selectedId, setSelectedId] = useState(
        () => (variants.find(({ stock }) => stock > 0) ?? variants[0])?.id,
    );
    const selected = variants.find(({ id }) => id === selectedId);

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
                <ProductArt
                    artwork={product.artwork}
                    color={selected?.color ?? product.color}
                    className="aspect-square rounded-3xl"
                />

                <div className="md:py-6">
                    <h1 className="font-display text-4xl font-bold text-balance">
                        {product.name}
                    </h1>
                    {selected ? (
                        <p
                            aria-live="polite"
                            className="mt-4 flex items-baseline gap-4"
                        >
                            <span className="text-2xl font-semibold">
                                {formatPrice(selected.price)}
                            </span>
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
                        <Form
                            key={selected.id}
                            {...store.form()}
                            options={{ preserveScroll: true }}
                            className="mt-8"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="variant_id"
                                        value={selected.id}
                                    />
                                    <div className="flex flex-wrap items-end gap-3">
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
                                            disabled={processing}
                                            className="h-11 min-w-36 flex-1 rounded-full sm:max-w-60"
                                        >
                                            {t('Add to cart')}
                                        </Button>
                                    </div>
                                    <InputError
                                        role="alert"
                                        className="mt-3"
                                        message={
                                            errors.quantity ?? errors.variant_id
                                        }
                                    />
                                </>
                            )}
                        </Form>
                    )}
                </div>
            </div>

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
