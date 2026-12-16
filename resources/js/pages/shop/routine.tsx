import { Head } from '@inertiajs/react';
import { ProductGrid } from '@/components/shop/product-card';
import { useTranslation } from '@/hooks/use-translation';
import { routineNames } from '@/lib/routine';
import type { RoutineStep } from '@/lib/routine';
import type { ProductCardData } from '@/types';

type Props = { steps: { step: RoutineStep; products: ProductCardData[] }[] };

export default function Routine({ steps }: Props) {
    const { t } = useTranslation();

    return (
        <div className="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
            <Head title={t('Skincare routine')} />
            <h1 className="font-display text-4xl font-bold">
                {t('Skincare routine')}
            </h1>
            <p className="mt-3 text-muted-foreground">
                {t('Use your products in this order, from step 1 to step 4.')}
            </p>
            {steps.map(({ step, products }) => (
                <section
                    key={step}
                    id={`step-${step}`}
                    className="mt-12 scroll-mt-6"
                >
                    <h2 className="mb-6 font-display text-2xl font-bold">
                        {t('Step :number', { number: step })}:{' '}
                        {t(routineNames[step])}
                    </h2>
                    {products.length > 0 ? (
                        <ProductGrid products={products} />
                    ) : (
                        <p className="text-muted-foreground">
                            {t('No products for this step yet.')}
                        </p>
                    )}
                </section>
            ))}
        </div>
    );
}
