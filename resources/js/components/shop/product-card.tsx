import { Link } from '@inertiajs/react';
import { ProductArt } from '@/components/shop/product-art';
import { QuickAdd } from '@/components/shop/quick-add';
import { formatPrice } from '@/lib/money';
import { show } from '@/routes/products';
import type { ProductCardData } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

export function ProductCard({ product }: { product: ProductCardData }) {
    const { t } = useTranslation();
    return (
        <Link
            href={show(product.slug)}
            prefetch
            cacheTags="cart"
            className="group block rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
        >
            <div className="relative overflow-hidden rounded-2xl">
                <ProductArt
                    artwork={product.artwork}
                    color={product.color}
                    className="aspect-square transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none"
                />
                {!product.in_stock && (
                    <span className="absolute top-3 left-3 rounded-full bg-[#232752] px-3 py-1 text-xs font-medium text-white">
                        {t('Sold out')}
                    </span>
                )}
            </div>
            <h3 className="mt-3 leading-snug font-medium group-hover:underline">
                {product.name}
            </h3>
            <p className="mt-1 flex flex-wrap items-baseline justify-between gap-x-3 text-sm text-muted-foreground">
                <span className="font-semibold text-foreground">
                    {formatPrice(product.price_from)}
                </span>
                {product.variants.length > 1 && (
                    <span>
                        {t(':count options', {
                            count: product.variants.length,
                        })}
                    </span>
                )}
            </p>
        </Link>
    );
}

export function ProductGrid({ products }: { products: ProductCardData[] }) {
    return (
        <ul className="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-6">
            {products.map((product) => (
                <li key={product.id} className="flex flex-col">
                    <ProductCard product={product} />
                    <QuickAdd product={product} />
                </li>
            ))}
        </ul>
    );
}
