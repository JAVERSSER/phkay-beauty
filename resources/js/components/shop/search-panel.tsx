import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { CatalogFilters } from '@/components/shop/catalog-filters';
import { ProductArt } from '@/components/shop/product-art';
import { SEARCH_DELAY, SearchInput } from '@/components/shop/search-input';
import { useTranslation } from '@/hooks/use-translation';
import { catalogQuery, noFilters } from '@/lib/catalog';
import { formatPrice } from '@/lib/money';
import { index, search, show } from '@/routes/products';
import type { Category, ProductCardData } from '@/types';

type Results = {
    total: number;
    products: ProductCardData[];
    categories: Category[];
    priceBounds: { min: number; max: number };
};

/** Live results for the Search tab on phones, with the product page's filters. */
export function SearchPanel({ onLeave }: { onLeave: () => void }) {
    const { t } = useTranslation();
    const [text, setText] = useState('');
    const [filters, setFilters] = useState(noFilters);
    const [results, setResults] = useState<Results | null>(null);
    const [failed, setFailed] = useState(false);
    const q = text.trim();

    const query = catalogQuery({ ...filters, q, sort: 'newest' });
    const url = search.url({ query });

    useEffect(() => {
        const request = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });

                if (!response.ok) {
                    throw new Error(`Search failed: ${response.status}`);
                }

                setResults((await response.json()) as Results);
                setFailed(false);
            } catch {
                // A newer search replaced this one; that is not a failure.
                if (!request.signal.aborted) {
                    setFailed(true);
                }
            }
        }, SEARCH_DELAY);

        return () => {
            clearTimeout(timer);
            request.abort();
        };
    }, [url]);

    // Older results stay visible until the new ones arrive, so nothing flickers.
    const visible = failed ? null : results;

    return (
        <>
            <div className="flex gap-2">
                <SearchInput
                    value={text}
                    onChange={(event) => setText(event.target.value)}
                    className="flex-1"
                />
                {results && (
                    <CatalogFilters
                        filters={{ ...filters, q, sort: 'newest' }}
                        categories={results.categories}
                        priceBounds={results.priceBounds}
                        total={results.total}
                        onApply={setFilters}
                    />
                )}
            </div>
            <div
                className="min-h-0 flex-1 overflow-y-auto overscroll-contain"
                // Scrolling the results hides the keyboard that covers them.
                onTouchMove={() => {
                    if (document.activeElement instanceof HTMLInputElement) {
                        document.activeElement.blur();
                    }
                }}
            >
                <p
                    aria-live="polite"
                    className="text-sm text-muted-foreground empty:hidden"
                >
                    {failed &&
                        t('Search is not working right now. Please try again.')}
                    {visible &&
                        (visible.total === 0
                            ? t('No products found.')
                            : t(
                                  visible.total === 1
                                      ? ':count product'
                                      : ':count products',
                                  { count: visible.total },
                              ))}
                </p>
                {visible && visible.total > 0 && (
                    <>
                        <ul className="mt-2 divide-y">
                            {visible.products.map((product) => (
                                <li key={product.id}>
                                    <Link
                                        href={show(product.slug)}
                                        onClick={onLeave}
                                        className="flex items-center gap-3 py-2.5"
                                    >
                                        <ProductArt
                                            artwork={product.artwork}
                                            photos={product.photos}
                                            color={product.color}
                                            className="size-14 shrink-0 rounded-xl"
                                        />
                                        <span className="min-w-0 flex-1 leading-snug font-medium">
                                            {product.name}
                                            {!product.in_stock && (
                                                <span className="block text-xs font-normal text-muted-foreground">
                                                    {t('Sold out')}
                                                </span>
                                            )}
                                        </span>
                                        <span className="text-sm font-semibold">
                                            {formatPrice(product.price_from)}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                        {visible.total > visible.products.length && (
                            <Link
                                href={index({ query })}
                                onClick={onLeave}
                                className="mt-2 block rounded-full border py-2.5 text-center text-sm font-medium"
                            >
                                {t('Show all results')}
                            </Link>
                        )}
                    </>
                )}
            </div>
        </>
    );
}
