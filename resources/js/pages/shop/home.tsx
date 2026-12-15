import { Head, Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { ProductArt } from '@/components/shop/product-art';
import { ProductGrid } from '@/components/shop/product-card';
import { index } from '@/routes/products';
import type { Category, ProductCardData } from '@/types';

type Props = {
    categories: (Category & { products_count: number })[];
    newest: ProductCardData[];
};

export default function Home({ categories, newest }: Props) {
    return (
        <>
            <Head title="Home" />

            <section className="overflow-hidden bg-[#232752] text-white">
                <div className="mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 sm:px-6 md:grid-cols-2 md:py-20">
                    <div>
                        <h1 className="font-display text-4xl leading-[1.05] font-bold text-balance sm:text-6xl">
                            Small things that make you shine
                        </h1>
                        <p className="mt-5 max-w-md text-lg text-white/80">
                            Skincare, sun care and makeup for warm days and late
                            nights.
                        </p>
                        <Link
                            href={index()}
                            className="mt-8 inline-flex rounded-full bg-star px-6 py-3 font-semibold text-[#232752] hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                        >
                            Shop all products
                        </Link>
                    </div>
                    <div className="relative mx-auto grid w-full max-w-md grid-cols-2 gap-4">
                        <AppLogoIcon className="absolute top-1/2 left-1/2 z-10 size-24 -translate-1/2 fill-star" />
                        {newest.slice(0, 4).map((product) => (
                            <ProductArt
                                key={product.id}
                                artwork={product.artwork}
                                color={product.color}
                                className="aspect-square rounded-3xl"
                            />
                        ))}
                    </div>
                </div>
            </section>

            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                <section className="mt-14">
                    <h2 className="font-display text-2xl font-bold">
                        Shop by category
                    </h2>
                    <ul className="mt-4 divide-y border-y">
                        {categories.map((category) => (
                            <li key={category.id}>
                                <Link
                                    href={index({
                                        query: { category: category.slug },
                                    })}
                                    className="flex items-baseline gap-4 px-2 py-4 hover:bg-accent"
                                >
                                    <span className="font-display text-lg font-bold sm:w-40">
                                        {category.name}
                                    </span>
                                    <span className="hidden text-muted-foreground sm:inline">
                                        {category.description}
                                    </span>
                                    <span className="ml-auto text-sm whitespace-nowrap text-muted-foreground">
                                        {category.products_count} products
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="mt-14">
                    <h2 className="mb-6 font-display text-2xl font-bold">
                        New in the shop
                    </h2>
                    <ProductGrid products={newest} />
                </section>
            </div>
        </>
    );
}
