import { Head, Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/order-status';
import { OrderSummary } from '@/components/shop/order-summary';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { index as orders } from '@/routes/orders';
import { index } from '@/routes/products';
import type { Order as OrderData } from '@/types';

export default function Order({ order }: { order: OrderData }) {
    return (
        <div className="mx-auto max-w-2xl px-4 pt-10 sm:px-6">
            <Head title={`Order #${order.id}`} />
            <Link href={orders()} className="text-sm hover:underline">
                All your orders
            </Link>
            <h1 className="mt-4 font-display text-4xl font-bold">
                {order.status === 'pending'
                    ? `Thank you, ${order.name}`
                    : `Order #${order.id}`}
            </h1>
            <p className="mt-3 flex flex-wrap items-center gap-3 text-muted-foreground">
                <OrderStatusBadge status={order.status} />
                Order #{order.id}, {formatDate(order.created_at)}
            </p>
            {!['delivered', 'cancelled'].includes(order.status) && (
                <p className="mt-3">You pay in cash when it arrives.</p>
            )}

            <div className="mt-8">
                <OrderSummary lines={order.items} total={order.total} />
            </div>

            <h2 className="mt-6 font-display text-xl font-bold">
                Delivering to
            </h2>
            <address className="mt-2 not-italic">
                {order.address}
                <br />
                {order.city}
                <br />
                {order.phone}
            </address>
            {order.note && (
                <p className="mt-2 text-muted-foreground">Note: {order.note}</p>
            )}

            <Button asChild variant="outline" className="mt-8 rounded-full">
                <Link href={index()}>Continue shopping</Link>
            </Button>
        </div>
    );
}
