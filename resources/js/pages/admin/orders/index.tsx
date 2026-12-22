import { Form, Head, Link, router } from '@inertiajs/react';
import { ClipboardList, Printer, X } from 'lucide-react';
import { useState } from 'react';
import { OrderStatusBadge } from '@/components/order-status';
import { LowStockAlert } from '@/components/low-stock-alert';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import { batch, index, picking, show, slips } from '@/routes/admin/orders';
import type { OrderStatus, OrderSummaryRow, Paginated } from '@/types';

type Row = OrderSummaryRow & {
    name: string;
    city: string;
    /** Cash on delivery, paid with ABA, or ABA chosen and not paid yet. */
    payment: 'cash' | 'paid' | 'unpaid';
};

type View = OrderStatus | 'todo' | 'all';

type Props = {
    orders: Paginated<Row>;
    counts: Partial<Record<OrderStatus, number>>;
    statuses: OrderStatus[];
    /** The statuses that still need work, shown together under "To do". */
    toDo: OrderStatus[];
    view: View;
    /** What the admin searched for, or an empty text. */
    q: string;
    lowStock: number;
};

/** The step forward that can be done for many orders at once. Cancelling is done one by one. */
const nextStep: Partial<Record<OrderStatus, OrderStatus>> = {
    pending: 'confirmed',
    confirmed: 'packing',
    packing: 'shipped',
    shipped: 'delivered',
};

const stepLabels: Partial<Record<OrderStatus, string>> = {
    confirmed: 'Confirm',
    packing: 'Start packing',
    shipped: 'Mark shipped',
    delivered: 'Mark delivered',
};

const paymentLabels: Record<
    Row['payment'],
    { text: string; className: string }
> = {
    paid: { text: 'ABA paid', className: 'bg-emerald-100 text-emerald-900' },
    unpaid: { text: 'ABA not paid', className: 'bg-red-100 text-red-900' },
    cash: { text: 'Cash', className: 'bg-zinc-100 text-zinc-800' },
};

const DAY = 24 * 60 * 60 * 1000;

/** How long an order has waited, for the orders still to do. Red from 2 days. */
function Waiting({ since }: { since: string }) {
    const days = Math.floor((Date.now() - new Date(since).getTime()) / DAY);

    if (days < 1) {
        return null;
    }

    return (
        <span
            className={cn(
                'block text-xs font-medium',
                days >= 2 ? 'text-red-700' : 'text-amber-700',
            )}
        >
            Waiting {days} {days === 1 ? 'day' : 'days'}
        </span>
    );
}

export default function AdminOrders({
    orders,
    counts,
    statuses,
    toDo,
    view,
    q,
    lowStock,
}: Props) {
    const count = (list: OrderStatus[]) =>
        list.reduce((sum, value) => sum + (counts[value] ?? 0), 0);
    const tabs: { value: View; label: string; count: number }[] = [
        { value: 'todo', label: 'To do', count: count(toDo) },
        ...statuses.map((value) => ({
            value,
            label: value,
            count: counts[value] ?? 0,
        })),
        { value: 'all', label: 'all', count: count(statuses) },
    ];
    const tabQuery = (value: View) => ({
        ...(value !== 'todo' ? { status: value } : {}),
        ...(q !== '' ? { q } : {}),
    });

    // Only orders on this page can be ticked, so a new page starts with none.
    const [selection, setSelection] = useState<{ page: Row[]; ids: number[] }>({
        page: orders.data,
        ids: [],
    });
    const ids = selection.page === orders.data ? selection.ids : [];
    const select = (next: number[]) =>
        setSelection({ page: orders.data, ids: next });
    const selected = orders.data.filter((order) => ids.includes(order.id));
    const allSelected =
        orders.data.length > 0 && selected.length === orders.data.length;
    const [busy, setBusy] = useState(false);

    // One button for each step the ticked orders can take, with how many will take it.
    const steps = Object.entries(
        selected.reduce<Partial<Record<OrderStatus, number[]>>>(
            (acc, order) => {
                const step = nextStep[order.status];

                if (step) {
                    acc[step] = [...(acc[step] ?? []), order.id];
                }

                return acc;
            },
            {},
        ),
    ) as [OrderStatus, number[]][];

    const move = (status: OrderStatus, orderIds: number[]) => {
        const telegram =
            status === 'packing' ? '' : ' Customers on Telegram get a message.';

        if (
            !window.confirm(
                `${stepLabels[status]} ${orderIds.length} ${orderIds.length === 1 ? 'order' : 'orders'}: ${orderIds.map((id) => `#${id}`).join(', ')}?${telegram}`,
            )
        ) {
            return;
        }

        router.patch(
            batch(),
            { ids: orderIds, status },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
                onSuccess: () => select([]),
            },
        );
    };

    return (
        <div className="p-4 md:p-6">
            <Head title="Orders" />
            <h1 className="font-display text-2xl font-bold">Orders</h1>
            <LowStockAlert count={lowStock} />

            <Form {...index.form()} role="search" className="mt-4 flex gap-2">
                {view !== 'todo' && (
                    <input type="hidden" name="status" value={view} />
                )}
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
                            query: view !== 'todo' ? { status: view } : {},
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
                        key={tab.value}
                        href={index({ query: tabQuery(tab.value) })}
                        aria-current={tab.value === view ? 'page' : undefined}
                        className={cn(
                            'rounded-full border px-3 py-1.5 capitalize',
                            tab.value === view
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'hover:bg-accent',
                        )}
                    >
                        {tab.label} ({tab.count})
                    </Link>
                ))}
            </nav>
            {view === 'todo' && orders.data.length > 0 && (
                <p className="mt-3 text-sm text-muted-foreground">
                    Pending, confirmed and packing orders, the oldest first.
                    Tick orders to move them on together, or to print their
                    picking list and slips.
                </p>
            )}

            {selected.length > 0 && (
                <div
                    role="region"
                    aria-label="Selected orders"
                    className="sticky top-2 z-10 mt-4 flex flex-wrap items-center gap-2 rounded-xl border bg-background p-3 shadow-sm"
                >
                    <span className="mr-2 text-sm font-medium">
                        {selected.length} selected
                    </span>
                    {steps.map(([status, orderIds]) => (
                        <Button
                            key={status}
                            type="button"
                            size="sm"
                            disabled={busy}
                            onClick={() => move(status, orderIds)}
                        >
                            {stepLabels[status]} ({orderIds.length})
                        </Button>
                    ))}
                    <Button variant="outline" size="sm" asChild>
                        <Link href={picking({ query: { ids } })}>
                            <ClipboardList aria-hidden="true" />
                            Picking list
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" asChild>
                        <Link href={slips({ query: { ids } })}>
                            <Printer aria-hidden="true" />
                            Packing slips
                        </Link>
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => select([])}
                    >
                        <X aria-hidden="true" />
                        Clear
                    </Button>
                </div>
            )}

            {orders.data.length === 0 ? (
                <p className="py-16 text-center text-muted-foreground">
                    {q !== ''
                        ? 'No orders found.'
                        : view === 'todo'
                          ? 'All done: no orders are waiting.'
                          : 'No orders here yet.'}
                </p>
            ) : (
                <div className="mt-6 overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th className="w-8 py-2 pr-3">
                                    <Checkbox
                                        checked={
                                            allSelected
                                                ? true
                                                : selected.length > 0
                                                  ? 'indeterminate'
                                                  : false
                                        }
                                        onCheckedChange={() =>
                                            select(
                                                allSelected
                                                    ? []
                                                    : orders.data.map(
                                                          (order) => order.id,
                                                      ),
                                            )
                                        }
                                        aria-label="Select all orders on this page"
                                    />
                                </th>
                                <th className="py-2 pr-4 font-medium">Order</th>
                                <th className="py-2 pr-4 font-medium">
                                    Customer
                                </th>
                                <th className="py-2 pr-4 font-medium">Date</th>
                                <th className="py-2 pr-4 font-medium">
                                    Status
                                </th>
                                <th className="py-2 pr-4 font-medium">
                                    Payment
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
                            {orders.data.map((order) => {
                                const checked = ids.includes(order.id);
                                const payment = paymentLabels[order.payment];

                                return (
                                    <tr
                                        key={order.id}
                                        className={cn(
                                            checked && 'bg-accent/50',
                                        )}
                                    >
                                        <td className="py-3 pr-3">
                                            <Checkbox
                                                checked={checked}
                                                onCheckedChange={() =>
                                                    select(
                                                        checked
                                                            ? ids.filter(
                                                                  (id) =>
                                                                      id !==
                                                                      order.id,
                                                              )
                                                            : [
                                                                  ...ids,
                                                                  order.id,
                                                              ],
                                                    )
                                                }
                                                aria-label={`Select order #${order.id}`}
                                            />
                                        </td>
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
                                            {toDo.includes(order.status) && (
                                                <Waiting
                                                    since={order.created_at}
                                                />
                                            )}
                                        </td>
                                        <td className="py-3 pr-4">
                                            <OrderStatusBadge
                                                status={order.status}
                                            />
                                        </td>
                                        <td className="py-3 pr-4">
                                            <span
                                                className={cn(
                                                    'inline-block rounded-full px-3 py-1 text-xs font-medium whitespace-nowrap',
                                                    payment.className,
                                                )}
                                            >
                                                {payment.text}
                                            </span>
                                        </td>
                                        <td className="py-3 pr-4 text-right">
                                            {order.items}
                                        </td>
                                        <td className="py-3 text-right font-semibold">
                                            {formatPrice(order.total)}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}
            <Pagination page={orders} />
        </div>
    );
}

AdminOrders.layout = { breadcrumbs: [{ title: 'Orders', href: index() }] };
