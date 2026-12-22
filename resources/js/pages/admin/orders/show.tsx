import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { Printer, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { OrderStatusBadge } from '@/components/order-status';
import { OrderSummary } from '@/components/shop/order-summary';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/date';
import { index, slip, tracking, update } from '@/routes/admin/orders';
import locations from '@/routes/admin/orders/locations';
import type { Order, OrderStatus, OrderUpdate } from '@/types';

type Props = {
    order: Order & { contact_telegram: boolean };
    email: string | null;
    telegram: string | null;
    accountDeleted: boolean;
    next: OrderStatus[];
    deliveryCompanies: string[];
    payment: { tran_id: string; paid_at: string | null } | null;
    timeline: OrderUpdate[];
    /** Confirming, shipping, location updates and the delivery also go to the customer's Telegram. */
    telegramMessages: boolean;
};

const statusNames: Record<OrderStatus, string> = {
    pending: 'Order placed',
    confirmed: 'Confirmed',
    packing: 'Packing started',
    shipped: 'Handed to the courier',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
};

/** Which items are in the box. Kept in this browser only, while packing. */
function usePacked(orderId: number) {
    const key = `packed-order-${orderId}`;
    const [packed, setPacked] = useState<number[]>(() => {
        try {
            return JSON.parse(localStorage.getItem(key) ?? '[]') as number[];
        } catch {
            return [];
        }
    });

    useEffect(() => {
        localStorage.setItem(key, JSON.stringify(packed));
    }, [key, packed]);

    const toggle = (id: number) =>
        setPacked((ids) =>
            ids.includes(id) ? ids.filter((i) => i !== id) : [...ids, id],
        );

    return [packed, toggle] as const;
}

const actions: Record<OrderStatus, string> = {
    pending: 'Mark as pending',
    confirmed: 'Confirm order',
    packing: 'Start packing',
    shipped: 'Mark as shipped',
    delivered: 'Mark as delivered',
    cancelled: 'Cancel order',
};

export default function AdminOrder({
    order,
    email,
    telegram,
    accountDeleted,
    next,
    deliveryCompanies,
    payment,
    timeline,
    telegramMessages,
}: Props) {
    const { errors } = usePage().props;
    const [busy, setBusy] = useState(false);
    const [packed, togglePacked] = usePacked(order.id);
    const preparing = ['confirmed', 'packing'].includes(order.status);
    const unpacked = order.items.filter((item) => !packed.includes(item.id));
    const place = [order.delivery_company, order.city]
        .filter(Boolean)
        .join(' ');
    const suggestions = [
        `Arrived at the ${place} branch`,
        `Ready to pick up at the ${place} branch`,
        'Out for delivery',
        'The courier could not reach you, we will try again',
    ];

    const change = (status: OrderStatus) => {
        if (
            status === 'shipped' &&
            unpacked.length > 0 &&
            !window.confirm(
                `${unpacked.length} item(s) are not ticked as packed. Ship anyway?`,
            )
        ) {
            return;
        }

        if (
            status === 'cancelled' &&
            !window.confirm(
                `Cancel order #${order.id}? Its items go back in stock. This cannot be undone.${payment?.paid_at ? ' The customer has paid: you must refund them in PayWay yourself.' : ''}`,
            )
        ) {
            return;
        }

        router.patch(
            update(order.id),
            { status },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <div className="max-w-4xl p-4 md:p-6">
            <Head title={`Order #${order.id}`} />
            <div className="flex flex-wrap items-center gap-3">
                <h1 className="font-display text-2xl font-bold">
                    Order #{order.id}
                </h1>
                <OrderStatusBadge status={order.status} />
            </div>
            <p className="mt-1 text-sm text-muted-foreground">
                {formatDate(order.created_at)}
            </p>
            <p className="mt-1 text-sm">
                {!payment && 'Cash on delivery'}
                {payment &&
                    (payment.paid_at
                        ? `Paid with ABA, ${formatDate(payment.paid_at)}`
                        : 'ABA payment, not paid')}
                {payment && ` (transaction ${payment.tran_id})`}
            </p>
            {payment?.paid_at && order.status === 'cancelled' && (
                <p className="mt-1 text-sm font-medium text-destructive">
                    This order was paid. Refund the customer in PayWay.
                </p>
            )}

            {(next.length > 0 || order.status !== 'cancelled') && (
                <div className="mt-6 flex flex-wrap gap-3">
                    {next.map((status) => (
                        <Button
                            key={status}
                            variant={
                                status === 'cancelled' ? 'outline' : 'default'
                            }
                            disabled={busy}
                            onClick={() => change(status)}
                        >
                            {actions[status]}
                        </Button>
                    ))}
                    {order.status !== 'cancelled' && (
                        <Button asChild variant="outline">
                            <Link href={slip(order.id)}>
                                <Printer aria-hidden="true" />
                                Packing slip
                            </Link>
                        </Button>
                    )}
                </div>
            )}
            <InputError role="alert" className="mt-3" message={errors.status} />

            <div className="mt-8 grid gap-10 md:grid-cols-[3fr_2fr]">
                <section>
                    <h2 className="mb-3 font-display text-lg font-bold">
                        Items
                    </h2>
                    {preparing && (
                        <fieldset className="mb-4 rounded-xl border p-4">
                            <legend className="px-1 text-sm font-medium">
                                Packing checklist (
                                {order.items.length - unpacked.length} of{' '}
                                {order.items.length})
                            </legend>
                            <ul className="space-y-2">
                                {order.items.map((item) => (
                                    <li key={item.id}>
                                        <label className="flex cursor-pointer items-center gap-3">
                                            <input
                                                type="checkbox"
                                                className="size-5 accent-primary"
                                                checked={packed.includes(
                                                    item.id,
                                                )}
                                                onChange={() =>
                                                    togglePacked(item.id)
                                                }
                                            />
                                            <span
                                                className={
                                                    packed.includes(item.id)
                                                        ? 'text-muted-foreground line-through'
                                                        : ''
                                                }
                                            >
                                                <strong>
                                                    × {item.quantity}
                                                </strong>{' '}
                                                {item.product_name} ·{' '}
                                                {item.variant_name}
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                            {unpacked.length === 0 && (
                                <p className="mt-3 text-sm font-medium text-emerald-700">
                                    Everything is in the box.
                                </p>
                            )}
                        </fieldset>
                    )}
                    <OrderSummary
                        lines={order.items}
                        total={order.total}
                        deliveryFee={order.delivery_fee}
                    />
                </section>
                <section>
                    <h2 className="mb-3 font-display text-lg font-bold">
                        Deliver to
                    </h2>
                    <address className="leading-relaxed not-italic">
                        {order.name}
                        <br />
                        {order.address}
                        <br />
                        {order.city}
                        <br />
                        {order.phone}
                        {order.contact_telegram && ' (contact on Telegram)'}
                        <br />
                        {telegram && (
                            <>
                                <a
                                    href={`https://t.me/${telegram}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="underline underline-offset-4"
                                >
                                    @{telegram}
                                </a>
                                <br />
                            </>
                        )}
                        {accountDeleted ? 'Account deleted' : email}
                    </address>
                    {order.note && (
                        <p className="mt-3 text-muted-foreground">
                            Note: {order.note}
                        </p>
                    )}
                    {order.status !== 'cancelled' && (
                        <Form
                            {...tracking.form(order.id)}
                            options={{ preserveScroll: true }}
                            className="mt-6 grid gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Label htmlFor="delivery_company">
                                        Delivery company
                                    </Label>
                                    <select
                                        id="delivery_company"
                                        name="delivery_company"
                                        defaultValue={
                                            order.delivery_company ?? ''
                                        }
                                        className="h-9 w-full rounded-md border bg-background px-2 text-sm"
                                    >
                                        <option value="">Not chosen</option>
                                        {deliveryCompanies.map((company) => (
                                            <option key={company}>
                                                {company}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={errors.delivery_company}
                                    />
                                    <Label htmlFor="tracking_number">
                                        Tracking number
                                    </Label>
                                    <Input
                                        id="tracking_number"
                                        name="tracking_number"
                                        maxLength={100}
                                        defaultValue={
                                            order.tracking_number ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.tracking_number}
                                    />
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Save tracking details
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </section>
            </div>

            <section className="mt-10 max-w-xl">
                <h2 className="mb-3 font-display text-lg font-bold">
                    Delivery timeline
                </h2>
                {order.status === 'shipped' && (
                    <Form
                        {...locations.store.form(order.id)}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="mb-5 grid gap-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <Label htmlFor="location">
                                    Where is the parcel now? The customer sees
                                    this.
                                </Label>
                                <div className="flex gap-2">
                                    <Input
                                        id="location"
                                        name="location"
                                        list="location-suggestions"
                                        maxLength={150}
                                        required
                                        placeholder={suggestions[0]}
                                    />
                                    <Button type="submit" disabled={processing}>
                                        Add
                                    </Button>
                                </div>
                                <datalist id="location-suggestions">
                                    {suggestions.map((text) => (
                                        <option key={text} value={text} />
                                    ))}
                                </datalist>
                                <p className="text-sm text-muted-foreground">
                                    {telegramMessages
                                        ? 'The customer also gets a Telegram message.'
                                        : 'The customer has no Telegram we can write to, so they only see it on their order.'}
                                </p>
                                <InputError message={errors.location} />
                            </>
                        )}
                    </Form>
                )}
                {timeline.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Nothing yet. Each step you take appears here.
                    </p>
                ) : (
                    <ol className="space-y-3 border-l pl-4">
                        {[...timeline].reverse().map((entry) => (
                            <li key={entry.id} className="text-sm">
                                <p className="font-medium">
                                    {entry.status
                                        ? statusNames[entry.status]
                                        : entry.location}
                                    {!entry.status && (
                                        <button
                                            type="button"
                                            aria-label="Remove this update"
                                            className="ml-2 align-middle text-muted-foreground hover:text-destructive"
                                            onClick={() =>
                                                window.confirm(
                                                    'Remove this update?',
                                                ) &&
                                                router.delete(
                                                    locations.destroy({
                                                        order: order.id,
                                                        update: entry.id,
                                                    }),
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <X className="inline size-4" />
                                        </button>
                                    )}
                                </p>
                                <p className="text-muted-foreground">
                                    {formatDate(entry.created_at)}
                                </p>
                            </li>
                        ))}
                    </ol>
                )}
            </section>
        </div>
    );
}

AdminOrder.layout = {
    breadcrumbs: [
        { title: 'Orders', href: index() },
        { title: 'Order details', href: index() },
    ],
};
