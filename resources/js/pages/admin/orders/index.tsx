import { Form, Head, Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/order-status';
import { LowStockAlert } from '@/components/low-stock-alert';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/admin/orders';
import type { OrderStatus, OrderSummaryRow, Paginated } from '@/types';

type Props = {
    orders: Paginated<OrderSummaryRow & { name: string; city: string }>;
    counts: Partial<Record<OrderStatus, number>>;
    statuses: OrderStatus[];
    status: OrderStatus | null;
    /** What the admin searched for, or an empty text. */
    q: string;
    lowStock: number;
};

export default function AdminOrders({
    orders,
    counts,
    statuses,
    status,
    q,
    lowStock,
}: Props) {
    const tabs = [
        {
            value: null,
            count: Object.values(counts).reduce((a, b) => a + b, 0),
        },
        ...statuses.map((value) => ({ value, count: counts[value] ?? 0 })),
    ];

    return (
        <div className="p-4 md:p-6">
            <Head title="Orders" />
            <h1 className="font-display text-2xl font-bold">Orders</h1>
            <LowStockAlert count={lowStock} />

            <Form {...index.form()} role="search" className="mt-4 flex gap-2">
                {status && <input type="hidden" name="status" value={status} />}
                <Input
                    key={q}
                    type="search"
                    name="q"
                    defaultValue={q}
                    maxLength={100}
                    placeholder="Order number, name, phone or tracking"
                    aria-label="Search orders"
                    className="max-w-sm"
                />
                <Button type="submit" variant="outline">
                    Search
                </Button>
            </Form>
            {q !== '' && (
                <p className="mt-2 text-sm">
                    Orders matching “{q}”.{' '}
                    <Link
                        href={index({
                            query: status ? { status } : {},
                        })}
                        className="font-medium underline underline-offset-4"
                    >
                        Clear search
                    </Link>
                </p>
            )}

            <nav
                aria-label="Order status"
                className="mt-4 flex flex-wrap gap-2 text-sm"
            >
                {tabs.map((tab) => (
                    <Link
                        key={tab.value ?? 'all'}
                        href={index({
                            query: {
                                ...(tab.value ? { status: tab.value } : {}),
                                ...(q !== '' ? { q } : {}),
                            },
                        })}
                        aria-current={tab.value === status ? 'page' : undefined}
                        className={cn(
                            'rounded-full border px-3 py-1.5 capitalize',
                            tab.value === status
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )}
                    >
                        {tab.value ?? 'all'} ({tab.count})
                    </Link>
                ))}
            </nav>

            {orders.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    {q !== '' ? 'No orders found.' : 'No orders here yet.'}
                </p>
            ) : (
                <div className="mt-6 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th className="py-2 pr-4 font-medium">Order</th>
                                <th className="py-2 pr-4 font-medium">
                                    Customer
                                </th>
                                <th className="py-2 pr-4 font-medium">Date</th>
                                <th className="py-2 pr-4 font-medium">
                                    Status
                                </th>
                                <th className="py-2 pr-4 text-right font-medium">
                                    Items
                                </th>
                                <th className="py-2 text-right font-medium">
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {orders.data.map((order) => (
                                <tr key={order.id}>
                                    <td className="py-3 pr-4">
                                        <Link
                                            href={show(order.id)}
                                            className="font-medium underline underline-offset-4"
                                        >
                                            #{order.id}
                                        </Link>
                                    </td>
                                    <td className="py-3 pr-4">
                                        {order.name}
                                        <span className="block text-muted-foreground">
                                            {order.city}
                                        </span>
                                    </td>
                                    <td className="py-3 pr-4 whitespace-nowrap">
                                        {formatDate(order.created_at)}
                                    </td>
                                    <td className="py-3 pr-4">
                                        <OrderStatusBadge
                                            status={order.status}
                                        />
                                    </td>
                                    <td className="py-3 pr-4 text-right">
                                        {order.items}
                                    </td>
                                    <td className="py-3 text-right font-semibold">
                                        {formatPrice(order.total)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={orders} />
        </div>
    );
}

AdminOrders.layout = { breadcrumbs: [{ title: 'Orders', href: index() }] };
