import { Form } from '@inertiajs/react';
import { RotateCcw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { again } from '@/routes/orders';

/** Puts the items of an old order in the cart and opens the cart. */
export function OrderAgain({
    orderId,
    className,
}: {
    orderId: number;
    className?: string;
}) {
    const { t } = useTranslation();

    return (
        <Form
            {...again.form(orderId)}
            // Stay at this order when nothing could be added to the cart.
            options={{
                preserveScroll: (page) => page.component !== 'shop/cart',
            }}
            // Product pages loaded ahead of time still show the old cart.
            invalidateCacheTags="cart"
            className={className}
        >
            {({ processing }) => (
                <Button
                    type="submit"
                    variant="outline"
                    className="rounded-full"
                    aria-label={t('Order #:id again', { id: orderId })}
                    disabled={processing}
                >
                    {processing ? <Spinner /> : <RotateCcw />}
                    {t('Order again')}
                </Button>
            )}
        </Form>
    );
}
