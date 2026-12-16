import { Head, Link } from '@inertiajs/react';
import { OrderStatusBadge } from '@/components/order-status';
import { CancelOrder } from '@/components/shop/cancel-order';
import { CheckoutSteps } from '@/components/shop/checkout-steps';
import { OrderAgain } from '@/components/shop/order-again';
import { OrderTracker } from '@/components/shop/order-tracker';
import { OrderSummary } from '@/components/shop/order-summary';
import { PayWithAba } from '@/components/shop/pay-with-aba';
import { PaymentSuccess } from '@/components/shop/payment-success';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/date';
import { index as orders, receipt } from '@/routes/orders';
import { index, show as product } from '@/routes/products';
import { useTranslation } from '@/hooks/use-translation';
import type { Order as OrderData, Payment } from '@/types';

type Props = {
    order: OrderData;
    payment: Payment | null;
    qr: string | null;
    canCancel: boolean;
    /** Products of a delivered order without a review by this customer. */
    toReview: { name: string; slug: string }[];
};

export default function Order({
    order,
    payment,
    qr,
    canCancel,
    toReview,
}: Props) {
    const { t, locale } = useTranslation();
    const title = t('Order #:id', { id: order.id });
    const unpaid = payment !== null && payment.paid_at === null;
    const awaitsPayment = unpaid && order.status === 'pending';
    // Later on, how far the delivery is matters more than the payment.
    const justPaid =
        payment?.paid_at != null &&
        ['pending', 'confirmed'].includes(order.status);
    const heading = awaitsPayment
        ? t('Scan to pay')
        : order.status === 'pending' ||
            (payment !== null && order.status === 'confirmed')
          ? t('Thank you, :name', { name: order.name })
          : title;

    return (
        <div className="mx-auto max-w-2xl px-4 pt-10 sm:px-6">
            <Head title={title} />
            {order.status === 'pending' && (
                <div className="mb-10">
                    <CheckoutSteps current={awaitsPayment ? 2 : 3} />
                </div>
            )}
            <Link href={orders()} className="text-sm hover:underline">
                {t('All your orders')}
            </Link>
            <h1 className="mt-4 font-display text-4xl font-bold">{heading}</h1>
            <p className="mt-3 flex flex-wrap items-center gap-3 text-muted-foreground">
                <OrderStatusBadge status={order.status} />
                {title}, {formatDate(order.created_at, locale)}
            </p>
            {!payment && !['delivered', 'cancelled'].includes(order.status) && (
                <p className="mt-3">{t('You pay in cash when it arrives.')}</p>
            )}
            {payment?.paid_at &&
                (justPaid ? (
                    <PaymentSuccess
                        orderId={order.id}
                        total={order.total}
                        paidAt={payment.paid_at}
                    />
                ) : (
                    <p className="mt-3">
                        {t('Paid with ABA on :date.', {
                            date: formatDate(payment.paid_at, locale),
                        })}{' '}
                        <Link
                            href={receipt(order.id)}
                            className="font-medium underline underline-offset-4"
                        >
                            {t('View receipt')}
                        </Link>
                    </p>
                ))}
            {unpaid && order.status === 'cancelled' && (
                <p role="status" className="mt-3">
                    {t('This order was cancelled before it was paid.')}
                </p>
            )}
            {awaitsPayment && (
                <PayWithAba
                    orderId={order.id}
                    total={order.total}
                    payment={payment}
                    qr={qr}
                />
            )}
            {canCancel && <CancelOrder orderId={order.id} />}

            {!awaitsPayment && order.status !== 'cancelled' && (
                <OrderTracker order={order} paid={payment?.paid_at != null} />
            )}

            {toReview.length > 0 && (
                <section className="mt-8 rounded-2xl border p-5">
                    <h2 className="font-display text-xl font-bold">
                        {t('How do you like your products?')}
                    </h2>
                    <ul className="mt-3 space-y-2">
                        {toReview.map(({ name, slug }) => (
                            <li key={slug}>
                                <Link
                                    href={`${product.url(slug)}#reviews`}
                                    className="font-medium underline underline-offset-4"
                                >
                                    {t('Review :product', { product: name })}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <div className="mt-8">
                <OrderSummary
                    lines={order.items}
                    total={order.total}
                    deliveryFee={order.delivery_fee}
                />
            </div>

            <h2 className="mt-6 font-display text-xl font-bold">
                {t('Delivering to')}
            </h2>
            <address className="mt-2 not-italic">
                {order.address}
                <br />
                {order.city}
                <br />
                {order.phone}
            </address>
            {order.note && (
                <p className="mt-2 text-muted-foreground">
                    {t('Note: :note', { note: order.note })}
                </p>
            )}

            <div className="mt-8 flex flex-wrap gap-3">
                {order.status !== 'pending' && (
                    <OrderAgain orderId={order.id} />
                )}
                <Button asChild variant="outline" className="rounded-full">
                    <Link href={index()}>{t('Continue shopping')}</Link>
                </Button>
            </div>
        </div>
    );
}
