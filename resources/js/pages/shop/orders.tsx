import { Head, Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/order-status';
import { Pagination } from '@/components/pagination';
import { OrderAgain } from '@/components/shop/order-again';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { show } from '@/routes/orders';
import { index as products } from '@/routes/products';
import { useTranslation } from '@/hooks/use-translation';
import type { OrderSummaryRow, Paginated } from '@/types';

export default function Orders({
    orders,
}: {
    orders: Paginated<OrderSummaryRow>;
}) {
    const { t, locale } = useTranslation();
    return (
        <div className="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
            <Head title={t('Your orders')} />
            <h1 className="font-display text-4xl font-bold">
                {t('Your orders')}
            </h1>

            {orders.data.length === 0 ? (
                <div className="py-16 text-center">
                    <p className="text-lg font-medium">
                        {t('You have not ordered anything yet.')}
                    </p>
                    <Button asChild className="mt-4 rounded-full">
                        <Link href={products()}>{t('Browse products')}</Link>
                    </Button>
                </div>
            ) : (
                <ul className="mt-6 divide-y border-y">
                    {orders.data.map((order) => (
                        <li key={order.id}>
                            <Link
                                href={show(order.id)}
                                className="flex items-center gap-4 px-2 py-4 hover:bg-accent"
                            >
                                <span className="min-w-0 flex-1">
                                    <span className="font-medium">
                                        {t('Order #:id', { id: order.id })}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {formatDate(order.created_at, locale)},{' '}
                                        {t(
                                            order.items === 1
                                                ? ':count item'
                                                : ':count items',
                                            { count: order.items },
                                        )}
                                    </span>
                                </span>
                                <OrderStatusBadge status={order.status} />
                                <span className="w-20 text-right font-semibold">
                                    {formatPrice(order.total)}
                                </span>
                            </Link>
                            {order.status !== 'pending' && (
                                <OrderAgain
                                    orderId={order.id}
                                    className="px-2 pb-4"
                                />
                            )}
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={orders} />
        </div>
    );
}
