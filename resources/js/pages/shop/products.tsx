import { Head, Link, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { CatalogFilters, priceLabel } from '@/components/shop/catalog-filters';
import { CatalogSearch } from '@/components/shop/catalog-search';
import { ProductGrid } from '@/components/shop/product-card';
import { Button } from '@/components/ui/button';
import { catalogQuery } from '@/lib/catalog';
import type { CatalogFilterValues } from '@/lib/catalog';
import { cn } from '@/lib/utils';
import { index } from '@/routes/products';
import type { Category, Paginated, ProductCardData } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    products: Paginated<ProductCardData>;
    categories: Category[];
    filters: CatalogFilterValues;
    priceBounds: { min: number; max: number };
};

const catalogUrl = (filters: CatalogFilterValues) =>
    index.url({ query: catalogQuery(filters) });

export default function Products({
    products,
    categories,
    filters,
    priceBounds,
}: Props) {
    const { t } = useTranslation();
    const current = categories.find(({ slug }) => slug === filters.category);
    const title = current?.name ?? t('All products');

    // Live searches replace the history entry, so "back" leaves the page
    // instead of removing one letter at a time.
    const apply = (changes: Partial<CatalogFilterValues>, replace = false) =>
        router.visit(catalogUrl({ ...filters, ...changes }), {
            preserveScroll: true,
            preserveState: true,
            replace,
        });

    const activeFilters = [
        (filters.min || filters.max) && {
            label: priceLabel(t, filters),
            remove: { min: '', max: '' },
        },
        filters.in_stock && {
            label: t('In stock only'),
            remove: { in_stock: false },
        },
    ].filter((filter) => !!filter);

    return (
        <div className="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
            <Head title={title} />

            <h1 className="font-display text-4xl font-bold">{title}</h1>
            <p className="mt-2 text-muted-foreground">
                {current?.description ?? t('Everything in the shop.')}
            </p>

            <nav
                aria-label={t('Categories')}
                className="mt-6 flex flex-wrap gap-2 text-sm font-medium"
            >
                {[{ slug: '', name: t('All') }, ...categories].map(
                    (category) => {
                        const active = category.slug === filters.category;

                        return (
                            <Link
                                key={category.slug}
                                href={catalogUrl({
                                    ...filters,
                                    category: category.slug,
                                })}
                                preserveScroll
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'rounded-full border px-4 py-2',
                                    active
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'hover:bg-accent',
                                )}
                            >
                                {category.name}
                            </Link>
                        );
                    },
                )}
            </nav>

            <div className="mt-6 flex flex-wrap items-center gap-x-5 gap-y-3 border-y py-4 text-sm">
                <CatalogSearch
                    value={filters.q}
                    onSearch={(q) => apply({ q }, true)}
                    className="w-full sm:w-80"
                />
                <CatalogFilters
                    filters={filters}
                    categories={categories}
                    priceBounds={priceBounds}
                    total={products.total}
                    onApply={apply}
                />
                <label className="flex items-center gap-2 sm:ml-auto">
                    {t('Sort by')}
                    <select
                        value={filters.sort}
                        onChange={(event) =>
                            apply({ sort: event.target.value })
                        }
                        className="h-9 rounded-md border bg-background px-2"
                    >
                        <option value="newest">{t('Newest')}</option>
                        <option value="price_asc">
                            {t('Price: low to high')}
                        </option>
                        <option value="price_desc">
                            {t('Price: high to low')}
                        </option>
                        <option value="name">{t('Name')}</option>
                    </select>
                </label>
            </div>

            {activeFilters.length > 0 && (
                <ul className="mt-4 flex flex-wrap gap-2 text-sm">
                    {activeFilters.map(({ label, remove }) => (
                        <li key={label}>
                            <button
                                type="button"
                                aria-label={t('Remove filter :name', {
                                    name: label,
                                })}
                                onClick={() => apply(remove)}
                                className="flex items-center gap-1.5 rounded-full bg-accent py-1.5 pr-2.5 pl-3.5 font-medium"
                            >
                                {label}
                                <X aria-hidden="true" className="size-4" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <p
                aria-live="polite"
                className="my-5 text-sm text-muted-foreground"
            >
                {t(
                    products.total === 1 ? ':count product' : ':count products',
                    { count: products.total },
                )}
                {filters.q && ` ${t('for “:search”', { search: filters.q })}`}
            </p>

            {products.data.length > 0 ? (
                <ProductGrid products={products.data} />
            ) : (
                <div className="py-16 text-center">
                    <p className="text-lg font-medium">
                        {t('No products match these filters.')}
                    </p>
                    <Button asChild variant="outline" className="mt-4">
                        <Link href={index()}>{t('Clear filters')}</Link>
                    </Button>
                </div>
            )}

            <Pagination page={products} />
        </div>
    );
}
