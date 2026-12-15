import { Head, Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/order-status';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { show } from '@/routes/orders';
import { index as products } from '@/routes/products';
import type { OrderSummaryRow, Paginated } from '@/types';

export default function Orders({
    orders,
}: {
    orders: Paginated<OrderSummaryRow>;
}) {
    return (
        <div className="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
            <Head title="Your orders" />
            <h1 className="font-display text-4xl font-bold">Your orders</h1>

            {orders.data.length === 0 ? (
                <div className="py-16 text-center">
                    <p className="text-lg font-medium">
                        You have not ordered anything yet.
                    </p>
                    <Button asChild className="mt-4 rounded-full">
                        <Link href={products()}>Browse products</Link>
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
                                        Order #{order.id}
                                    </span>
                                    <span className="block text-sm text-muted-foreground">
                                        {formatDate(order.created_at)},{' '}
                                        {order.items}{' '}
                                        {order.items === 1 ? 'item' : 'items'}
                                    </span>
                                </span>
                                <OrderStatusBadge status={order.status} />
                                <span className="w-20 text-right font-semibold">
                                    {formatPrice(order.total)}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
            <Pagination page={orders} />
        </div>
    );
}
