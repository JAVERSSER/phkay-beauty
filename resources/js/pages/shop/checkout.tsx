import { Form, Head, usePage } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { OrderSummary } from '@/components/shop/order-summary';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/checkout';
import type { CartLine } from '@/types';

type Props = { lines: CartLine[]; total: number };

const fields = [
    { name: 'name', label: 'Full name', type: 'text', autoComplete: 'name' },
    { name: 'phone', label: 'Phone number', type: 'tel', autoComplete: 'tel' },
    {
        name: 'address',
        label: 'House and street',
        type: 'text',
        autoComplete: 'street-address',
    },
    {
        name: 'city',
        label: 'City or province',
        type: 'text',
        autoComplete: 'address-level2',
    },
];

export default function Checkout({ lines, total }: Props) {
    const { auth } = usePage().props;

    return (
        <div className="mx-auto max-w-5xl px-4 pt-10 sm:px-6">
            <Head title="Checkout" />
            <h1 className="font-display text-4xl font-bold">Checkout</h1>

            <div className="mt-8 grid gap-12 md:grid-cols-[3fr_2fr]">
                <Form {...store.form()} className="grid gap-5">
                    {({ processing, errors }) => (
                        <>
                            <h2 className="font-display text-xl font-bold">
                                Delivery details
                            </h2>
                            <input type="hidden" name="total" value={total} />
                            {fields.map((field) => (
                                <div key={field.name} className="grid gap-2">
                                    <Label htmlFor={field.name}>
                                        {field.label}
                                    </Label>
                                    <Input
                                        id={field.name}
                                        {...field}
                                        required
                                        maxLength={
                                            field.name === 'phone' ? 30 : 255
                                        }
                                        defaultValue={
                                            field.name === 'name'
                                                ? auth.user.name
                                                : ''
                                        }
                                    />
                                    <InputError message={errors[field.name]} />
                                </div>
                            ))}
                            <div className="grid gap-2">
                                <Label htmlFor="note">
                                    Note for the driver (optional)
                                </Label>
                                <Input id="note" name="note" maxLength={500} />
                                <InputError message={errors.note} />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                You pay in cash when the order arrives.
                            </p>
                            <InputError role="alert" message={errors.cart} />
                            <Button
                                type="submit"
                                disabled={processing}
                                className="h-11 rounded-full"
                            >
                                {processing && <Spinner />}
                                Place order
                            </Button>
                        </>
                    )}
                </Form>

                <section>
                    <h2 className="mb-4 font-display text-xl font-bold">
                        Your order
                    </h2>
                    <OrderSummary lines={lines} total={total} />
                </section>
            </div>
        </div>
    );
}
