import { Link } from '@inertiajs/react';
import { ReceiptText } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { receipt } from '@/routes/orders';

/** The circle pops in and the tick is drawn. Without motion it is simply there. */
function SuccessTick() {
    return (
        <span aria-hidden="true" className="relative size-24">
            <span className="absolute inset-0 scale-150 rounded-full bg-emerald-500 opacity-0 motion-safe:animate-success-ripple" />
            <svg
                viewBox="0 0 96 96"
                fill="none"
                className="relative size-full motion-safe:animate-success-circle"
            >
                <circle cx="48" cy="48" r="48" className="fill-emerald-600" />
                <path
                    d="M28 50l14 14 27-30"
                    // So the animation does not need the real length.
                    pathLength={1}
                    strokeDasharray={1}
                    strokeWidth={8}
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    className="stroke-white motion-safe:animate-success-tick"
                />
            </svg>
        </span>
    );
}

type Props = {
    orderId: number;
    /** In cents, with delivery. */
    total: number;
    paidAt: string;
};

/** Takes the place of the QR code as soon as the payment is verified. */
export function PaymentSuccess({ orderId, total, paidAt }: Props) {
    const { t, locale } = useTranslation();

    return (
        <section className="mt-6 flex flex-col items-center gap-6 overflow-hidden rounded-2xl border px-6 py-10 text-center">
            <SuccessTick />
            <div className="flex flex-col items-center gap-2 motion-safe:animate-success-text">
                <div role="status">
                    <h2 className="font-display text-2xl font-bold">
                        {t('Payment successful')}
                    </h2>
                    <p className="mt-2 font-display text-3xl font-bold">
                        {formatPrice(total)}
                    </p>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {t('Paid with ABA on :date.', {
                            date: formatDate(paidAt, locale),
                        })}
                    </p>
                </div>
                <Button asChild className="mt-4 h-11 rounded-full px-6">
                    <Link href={receipt(orderId)}>
                        <ReceiptText aria-hidden="true" />
                        {t('View receipt')}
                    </Link>
                </Button>
            </div>
        </section>
    );
}
