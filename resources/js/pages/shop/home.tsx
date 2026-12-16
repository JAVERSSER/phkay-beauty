import { Head, Link, usePage } from '@inertiajs/react';
import { BadgeCheck } from 'lucide-react';
import { HeroSlideshow } from '@/components/shop/hero-slideshow';
import { ProductGrid } from '@/components/shop/product-card';
import { routineNames, routineSteps } from '@/lib/routine';
import { routine } from '@/routes';
import { index } from '@/routes/products';
import type { Category, ProductCardData } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    categories: (Category & { products_count: number })[];
    newest: ProductCardData[];
    hasRoutine: boolean;
};

export default function Home({ categories, newest, hasRoutine }: Props) {
    const { t } = useTranslation();
    const { name, official } = usePage().props;
    return (
        <>
            <Head title={t('Home')} />

            <HeroSlideshow products={newest} />

            <div className="mx-auto max-w-6xl px-4 sm:px-6">
                {official && (
                    <p className="mt-8 flex items-center gap-3 rounded-2xl border p-4">
                        <BadgeCheck
                            aria-hidden="true"
                            className="size-7 shrink-0 text-primary"
                        />
                        <span>
                            <strong>
                                {t(':name official store', { name })}
                            </strong>
                            <span className="block text-sm text-muted-foreground">
                                {t(
                                    '100% authentic, straight from the brand and sold only in this app.',
                                )}
                            </span>
                        </span>
                    </p>
                )}

                {hasRoutine && (
                    <section className="mt-14">
                        <h2 className="font-display text-2xl font-bold">
                            {t('Skincare routine')}
                        </h2>
                        <ol className="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                            {routineSteps.map((step) => (
                                <li key={step}>
                                    <Link
                                        href={`${routine.url()}#step-${step}`}
                                        className="block h-full rounded-2xl border p-4 hover:bg-accent"
                                    >
                                        <span className="text-sm text-muted-foreground">
                                            {t('Step :number', {
                                                number: step,
                                            })}
                                        </span>
                                        <span className="mt-1 block font-medium">
                                            {t(routineNames[step])}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ol>
                    </section>
                )}

                <section className="mt-14">
                    <h2 className="font-display text-2xl font-bold">
                        {t('Shop by category')}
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
                                        {t(
                                            category.products_count === 1
                                                ? ':count product'
                                                : ':count products',
                                            { count: category.products_count },
                                        )}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="mt-14">
                    <h2 className="mb-6 font-display text-2xl font-bold">
                        {t('New in the shop')}
                    </h2>
                    <ProductGrid products={newest} />
                </section>
            </div>
        </>
    );
}
