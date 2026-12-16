import { Form, Head, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/money';

type Props = {
    orderId: number;
    total: number;
    state: 'open' | 'paid' | 'dead';
};

/** For developers only, so it is not translated. */
export default function SimulatedPayment({ orderId, total, state }: Props) {
    // The address holds the signature, so the button must send it back as is.
    const { url } = usePage();

    return (
        <div className="mx-auto max-w-sm px-4 pt-16 text-center">
            <Head title="Payment test" />
            <p className="rounded-lg bg-amber-100 p-3 text-sm text-amber-900">
                This is a test. No real money moves and this is not ABA.
            </p>
            <h1 className="mt-8 text-lg">Order #{orderId}</h1>
            <p className="mt-2 font-display text-5xl font-bold">
                {formatPrice(total)}
            </p>
            {state === 'open' && (
                <Form action={url} method="post" className="mt-8">
                    {({ processing }) => (
                        <Button
                            type="submit"
                            disabled={processing}
                            className="h-12 w-full rounded-full"
                        >
                            Pretend to pay
                        </Button>
                    )}
                </Form>
            )}
            <p role="status" className="mt-8">
                {state === 'paid' && 'Paid. Look at the order page now.'}
                {state === 'dead' && 'This payment was closed.'}
            </p>
        </div>
    );
}
