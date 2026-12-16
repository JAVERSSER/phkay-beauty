import { Form, usePoll } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { formatDate } from '@/lib/date';
import { formatPrice } from '@/lib/money';
import { payment as requestQr } from '@/routes/orders';
import type { Payment } from '@/types';

type Props = {
    orderId: number;
    total: number;
    payment: Payment;
    qr: string | null;
};

/** The QR code. It disappears by itself when the payment arrives. */
export function PayWithAba({ orderId, total, payment, qr }: Props) {
    const { t, locale } = useTranslation();

    // Each reload makes the server ask ABA whether the money is there.
    usePoll(4000, { only: ['order', 'payment', 'canCancel'] });

    if (!qr) {
        return (
            <Form {...requestQr.form(orderId)} className="mt-6">
                {({ processing }) => (
                    <>
                        <p role="alert">
                            {t(
                                'ABA could not be reached. Your order is saved, but you have not paid yet.',
                            )}
                        </p>
                        <Button
                            type="submit"
                            disabled={processing}
                            className="mt-4 rounded-full"
                        >
                            {processing && <Spinner />}
                            {t('Try again')}
                        </Button>
                    </>
                )}
            </Form>
        );
    }

    return (
        <section className="mt-6 flex flex-col items-center gap-4 rounded-2xl border p-6 text-center">
            <p className="font-display text-3xl font-bold">
                {formatPrice(total)}
            </p>
            {/* Always dark on white: bank apps cannot read inverted codes. */}
            <img
                src={qr}
                alt={t('KHQR code to pay this order')}
                className="size-64 rounded-xl bg-white"
            />
            {payment.deeplink && (
                <Button asChild className="h-11 rounded-full md:hidden">
                    <a href={payment.deeplink}>{t('Open ABA Mobile')}</a>
                </Button>
            )}
            <p>
                {t(
                    'Open ABA Mobile and scan this code. Other bank apps with KHQR work too.',
                )}
            </p>
            <p className="text-sm text-muted-foreground">
                {t('Pay before :date. After that the order is cancelled.', {
                    date: formatDate(payment.expires_at, locale),
                })}
            </p>
            <p role="status" className="flex items-center gap-2 text-sm">
                <Spinner /> {t('Waiting for your payment...')}
            </p>
        </section>
    );
}
