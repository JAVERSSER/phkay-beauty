import { Head, Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { ProductGrid } from '@/components/shop/product-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { index } from '@/routes/products';
import type { Category, ProductCardData } from '@/types';

type Filters = {
    q: string;
    category: string;
    sort: string;
    in_stock: boolean;
};

type Props = {
    products: {
        data: ProductCardData[];
        total: number;
        current_page: number;
        last_page: number;
        prev_url: string | null;
        next_url: string | null;
    };
    categories: Category[];
    filters: Filters;
};

/** Build a catalog URL, leaving out filters that are at their default. */
function catalogUrl(filters: Filters): string {
    const query: Record<string, string> = {};

    if (filters.q) {
        query.q = filters.q;
    }

    if (filters.category) {
        query.category = filters.category;
    }

    if (filters.sort !== 'newest') {
        query.sort = filters.sort;
    }

    if (filters.in_stock) {
        query.in_stock = '1';
    }

    return index.url({ query });
}

export default function Products({ products, categories, filters }: Props) {
    const current = categories.find(({ slug }) => slug === filters.category);
    const title = current?.name ?? 'All products';

    const apply = (changes: Partial<Filters>) =>
        router.visit(catalogUrl({ ...filters, ...changes }), {
            preserveScroll: true,
            preserveState: true,
        });

    return (
        <div className="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
            <Head title={title} />

            <h1 className="font-display text-4xl font-bold">{title}</h1>
            <p className="mt-2 text-muted-foreground">
                {current?.description ?? 'Everything in the shop.'}
            </p>

            <nav
                aria-label="Categories"
                className="mt-6 flex flex-wrap gap-2 text-sm font-medium"
            >
                {[{ slug: '', name: 'All' }, ...categories].map((category) => {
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
                })}
            </nav>

            <div className="mt-6 flex flex-wrap items-center gap-x-5 gap-y-3 border-y py-4 text-sm">
                <form
                    role="search"
                    className="flex w-full gap-2 sm:w-80"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const q = new FormData(event.currentTarget).get('q');
                        apply({ q: typeof q === 'string' ? q.trim() : '' });
                    }}
                >
                    <Input
                        key={filters.q}
                        type="search"
                        name="q"
                        defaultValue={filters.q}
                        maxLength={100}
                        placeholder="Search by name"
                        aria-label="Search products"
                    />
                    <Button type="submit" size="icon" aria-label="Search">
                        <Search />
                    </Button>
                </form>
                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={filters.in_stock}
                        onChange={(event) =>
                            apply({ in_stock: event.target.checked })
                        }
                        className="size-4 accent-primary"
                    />
                    In stock only
                </label>
                <label className="flex items-center gap-2 sm:ml-auto">
                    Sort by
                    <select
                        value={filters.sort}
                        onChange={(event) =>
                            apply({ sort: event.target.value })
                        }
                        className="h-9 rounded-md border bg-background px-2"
                    >
                        <option value="newest">Newest</option>
                        <option value="price_asc">Price: low to high</option>
                        <option value="price_desc">Price: high to low</option>
                        <option value="name">Name</option>
                    </select>
                </label>
            </div>

            <p
                aria-live="polite"
                className="my-5 text-sm text-muted-foreground"
            >
                {products.total} {products.total === 1 ? 'product' : 'products'}
                {filters.q && ` for “${filters.q}”`}
            </p>

            {products.data.length > 0 ? (
                <ProductGrid products={products.data} />
            ) : (
                <div className="py-16 text-center">
                    <p className="text-lg font-medium">
                        No products match these filters.
                    </p>
                    <Button asChild variant="outline" className="mt-4">
                        <Link href={index()}>Clear filters</Link>
                    </Button>
                </div>
            )}

            {products.last_page > 1 && (
                <nav
                    aria-label="Pages"
                    className="mt-12 flex items-center justify-center gap-4 text-sm"
                >
                    <PageLink url={products.prev_url}>Previous</PageLink>
                    <span>
                        Page {products.current_page} of {products.last_page}
                    </span>
                    <PageLink url={products.next_url}>Next</PageLink>
                </nav>
            )}
        </div>
    );
}

function PageLink({ url, children }: { url: string | null; children: string }) {
    return url ? (
        <Button asChild variant="outline">
            <Link href={url}>{children}</Link>
        </Button>
    ) : (
        <Button variant="outline" disabled>
            {children}
        </Button>
    );
}
