import { Head, Link } from '@inertiajs/react';
import { OrderSummary } from '@/components/shop/order-summary';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/products';
import type { Order as OrderData } from '@/types';

export default function Order({ order }: { order: OrderData }) {
    return (
        <div className="mx-auto max-w-2xl px-4 pt-10 sm:px-6">
            <Head title={`Order #${order.id}`} />
            <h1 className="font-display text-4xl font-bold">
                Thank you, {order.name}
            </h1>
            <p className="mt-3 text-muted-foreground">
                Order #{order.id} is {order.status}. You pay in cash when it
                arrives.
            </p>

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
