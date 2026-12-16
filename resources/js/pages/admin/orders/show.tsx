import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { OrderStatusBadge } from '@/components/order-status';
import { OrderSummary } from '@/components/shop/order-summary';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate } from '@/lib/date';
import { index, tracking, update } from '@/routes/admin/orders';
import type { Order, OrderStatus } from '@/types';

type Props = {
    order: Order & { contact_telegram: boolean };
    email: string | null;
    telegram: string | null;
    accountDeleted: boolean;
    next: OrderStatus[];
    deliveryCompanies: string[];
    payment: { tran_id: string; paid_at: string | null } | null;
};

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
}: Props) {
    const { errors } = usePage().props;
    const [busy, setBusy] = useState(false);

    const change = (status: OrderStatus) => {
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

            {next.length > 0 && (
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
                </div>
            )}
            <InputError role="alert" className="mt-3" message={errors.status} />

            <div className="mt-8 grid gap-10 md:grid-cols-[3fr_2fr]">
                <section>
                    <h2 className="mb-3 font-display text-lg font-bold">
                        Items
                    </h2>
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
        </div>
    );
}

AdminOrder.layout = {
    breadcrumbs: [
        { title: 'Orders', href: index() },
        { title: 'Order details', href: index() },
    ],
};
