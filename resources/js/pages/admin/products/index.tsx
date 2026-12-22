import { Form, Head, Link } from '@inertiajs/react';
import { LowStockAlert } from '@/components/low-stock-alert';
import { Pagination } from '@/components/pagination';
import { ProductArt } from '@/components/shop/product-art';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { create, edit, index } from '@/routes/admin/products';
import type { Artwork, Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    slug: string;
    artwork: Artwork;
    photos: string[];
    color: string;
    price_from: number;
    is_active: boolean;
    category: string | null;
    stock: number;
    /** Options that are almost or completely sold out. */
    low: { id: number; name: string; stock: number }[];
};

export default function AdminProducts({
    products,
    q,
    low,
    category,
    lowStock,
}: {
    products: Paginated<Row>;
    q: string;
    /** Only products with low stock are listed. */
    low: boolean;
    /** Only the products of this category are listed. */
    category: { id: number; name: string } | null;
    lowStock: number;
}) {
    return (
        <div className="p-4 md:p-6">
            <Head title="Products" />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="font-display text-2xl font-bold">Products</h1>
                <Button asChild>
                    <Link href={create()}>Add product</Link>
                </Button>
            </div>

            {low ? (
                <p className="mt-4 text-sm">
                    Only products with low stock.{' '}
                    <Link
                        href={index()}
                        className="font-medium underline underline-offset-4"
                    >
                        Show all products
                    </Link>
                </p>
            ) : (
                <LowStockAlert count={lowStock} />
            )}

            {category && (
                <p className="mt-4 text-sm">
                    Only products in {category.name}.{' '}
                    <Link
                        href={index()}
                        className="font-medium underline underline-offset-4"
                    >
                        Show all products
                    </Link>
                </p>
            )}

            <Form {...index.form()} role="search" className="mt-4 flex gap-2">
                {category && (
                    <input type="hidden" name="category" value={category.id} />
                )}
                <Input
                    key={q}
                    type="search"
                    name="q"
                    defaultValue={q}
                    maxLength={100}
                    placeholder="Search by name"
                    aria-label="Search products"
                    className="max-w-xs"
                />
                <Button type="submit" variant="outline">
                    Search
                </Button>
            </Form>

            {products.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    No products found.
                </p>
            ) : (
                <div className="mt-6 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th className="py-2 pr-4 font-medium">
                                    Product
                                </th>
                                <th className="py-2 pr-4 font-medium">
                                    Category
                                </th>
                                <th className="py-2 pr-4 font-medium">
                                    In shop
                                </th>
                                <th className="py-2 pr-4 text-right font-medium">
                                    Price from
                                </th>
                                <th className="py-2 text-right font-medium">
                                    Stock
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {products.data.map((product) => (
                                <tr key={product.id}>
                                    <td className="py-2 pr-4">
                                        <Link
                                            href={edit(product.slug)}
                                            className="flex min-w-48 items-center gap-3 font-medium hover:underline"
                                        >
                                            <ProductArt
                                                artwork={product.artwork}
                                                photos={product.photos}
                                                color={product.color}
                                                className="size-11 shrink-0 rounded-lg"
                                            />
                                            {product.name}
                                        </Link>
                                    </td>
                                    <td className="py-2 pr-4 whitespace-nowrap">
                                        {product.category}
                                    </td>
                                    <td className="py-2 pr-4">
                                        {product.is_active
                                            ? 'Visible'
                                            : 'Hidden'}
                                    </td>
                                    <td className="py-2 pr-4 text-right">
                                        {formatPrice(product.price_from)}
                                    </td>
                                    <td
                                        className={cn(
                                            'py-2 text-right',
                                            product.low.length > 0 &&
                                                'font-semibold text-red-600 dark:text-red-400',
                                        )}
                                    >
                                        {product.stock}
                                        {product.low.map((option) => (
                                            <span
                                                key={option.id}
                                                className="block text-xs font-normal whitespace-nowrap"
                                            >
                                                {option.name}: {option.stock}
                                            </span>
                                        ))}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={products} />
        </div>
    );
}

AdminProducts.layout = { breadcrumbs: [{ title: 'Products', href: index() }] };
