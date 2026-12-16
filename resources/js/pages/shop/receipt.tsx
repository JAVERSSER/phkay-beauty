import { Head, Link, usePage } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { OrderSummary } from '@/components/shop/order-summary';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/date';
import { show } from '@/routes/orders';
import type { Order, PaidPayment } from '@/types';

type Props = {
    order: Omit<
        Order,
        | 'status'
        | 'created_at'
        | 'note'
        | 'delivery_company'
        | 'tracking_number'
    >;
    payment: PaidPayment;
};

/** Printing leaves out the menus and buttons, see the print: classes. */
export default function Receipt({ order, payment }: Props) {
    const { t, locale } = useTranslation();
    const { name } = usePage().props;

    const details = [
        [t('Paid on'), formatDate(payment.paid_at, locale)],
        [t('Paid with'), 'ABA KHQR'],
        [t('Transaction number'), payment.tran_id],
        [t('Name'), order.name],
        [t('Phone number'), order.phone],
        [t('Delivering to'), `${order.address}, ${order.city}`],
    ];

    return (
        <div className="mx-auto max-w-lg px-4 pt-10 sm:px-6 print:max-w-none print:p-0">
            <Head title={t('Receipt for order #:id', { id: order.id })} />
            <Link
                href={show(order.id)}
                className="text-sm hover:underline print:hidden"
            >
                {t('Back to your order')}
            </Link>

            <article className="mt-4 rounded-2xl border p-6 sm:p-8 print:mt-0 print:border-0 print:p-0">
                <header className="border-b border-dashed pb-6 text-center">
                    <p className="flex items-center justify-center gap-2 font-display text-lg font-bold">
                        <AppLogoIcon
                            aria-hidden="true"
                            className="size-6 fill-star"
                        />
                        {name}
                    </p>
                    <h1 className="mt-4 font-display text-3xl font-bold">
                        {t('Receipt')}
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        {t('Order #:id', { id: order.id })}
                    </p>
                </header>
                <dl className="space-y-3 py-6 text-sm">
                    {details.map(([label, value]) => (
                        <div key={label} className="flex justify-between gap-6">
                            <dt className="shrink-0 text-muted-foreground">
                                {label}
                            </dt>
                            <dd className="min-w-0 text-right font-medium wrap-anywhere">
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
                <OrderSummary
                    lines={order.items}
                    total={order.total}
                    deliveryFee={order.delivery_fee}
                />
            </article>

            <Button
                type="button"
                onClick={() => window.print()}
                className="mt-6 h-11 w-full rounded-full print:hidden"
            >
                <Printer aria-hidden="true" />
                {t('Print or save as PDF')}
            </Button>
        </div>
    );
}
