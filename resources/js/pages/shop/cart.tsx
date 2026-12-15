import { Head, Link, router, usePage } from '@inertiajs/react';
import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { ProductArt } from '@/components/shop/product-art';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/money';
import { destroy, update } from '@/routes/cart';
import { create as checkout } from '@/routes/checkout';
import { index, show } from '@/routes/products';
import type { CartLine } from '@/types';

type Props = { lines: CartLine[]; total: number };

export default function Cart({ lines, total }: Props) {
    const { errors } = usePage().props;
    const [busy, setBusy] = useState(false);
    const hasProblem = lines.some(({ quantity, stock }) => quantity > stock);

    const options = {
        preserveScroll: true,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
    };

    return (
        <div className="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
            <Head title="Cart" />
            <h1 className="font-display text-4xl font-bold">Your cart</h1>
            <InputError
                role="alert"
                className="mt-4"
                message={errors.cart ?? errors.quantity}
            />

            {lines.length === 0 ? (
                <div className="py-16 text-center">
                    <p className="text-lg font-medium">Your cart is empty.</p>
                    <Button asChild className="mt-4 rounded-full">
                        <Link href={index()}>Browse products</Link>
                    </Button>
                </div>
            ) : (
                <>
                    <ul className="mt-6 divide-y border-y">
                        {lines.map((line) => (
                            <li
                                key={line.variant_id}
                                className="flex gap-4 py-5"
                            >
                                <ProductArt
                                    artwork={line.artwork}
                                    color={line.color}
                                    className="size-20 shrink-0 rounded-xl sm:size-24"
                                />
                                <div className="min-w-0 flex-1">
                                    <div className="flex justify-between gap-4">
                                        <Link
                                            href={show(line.slug)}
                                            className="font-medium hover:underline"
                                        >
                                            {line.product_name}
                                        </Link>
                                        <span className="font-semibold">
                                            {formatPrice(
                                                line.price * line.quantity,
                                            )}
                                        </span>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {line.variant_name},{' '}
                                        {formatPrice(line.price)} each
                                    </p>
                                    <div className="mt-3 flex items-center gap-2">
                                        <Button
                                            variant="outline"
                                            size="icon"
                                            aria-label={`One less ${line.product_name}`}
                                            disabled={
                                                busy || line.quantity <= 1
                                            }
                                            onClick={() =>
                                                router.patch(
                                                    update(line.variant_id),
                                                    {
                                                        // Jump straight to what is left if stock dropped.
                                                        quantity: Math.max(
                                                            1,
                                                            Math.min(
                                                                line.quantity -
                                                                    1,
                                                                line.stock,
                                                            ),
                                                        ),
                                                    },
                                                    options,
                                                )
                                            }
                                        >
                                            <Minus />
                                        </Button>
                                        <span className="w-8 text-center">
                                            {line.quantity}
                                        </span>
                                        <Button
                                            variant="outline"
                                            size="icon"
                                            aria-label={`One more ${line.product_name}`}
                                            disabled={
                                                busy ||
                                                line.quantity >= line.stock
                                            }
                                            onClick={() =>
                                                router.patch(
                                                    update(line.variant_id),
                                                    {
                                                        quantity:
                                                            line.quantity + 1,
                                                    },
                                                    options,
                                                )
                                            }
                                        >
                                            <Plus />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            className="ml-auto"
                                            aria-label={`Remove ${line.product_name}`}
                                            disabled={busy}
                                            onClick={() =>
                                                router.delete(
                                                    destroy(line.variant_id),
                                                    options,
                                                )
                                            }
                                        >
                                            Remove
                                        </Button>
                                    </div>
                                    {line.quantity > line.stock && (
                                        <InputError
                                            className="mt-2"
                                            message={
                                                line.stock === 0
                                                    ? 'This just sold out. Please remove it.'
                                                    : `Only ${line.stock} left. Please lower the quantity.`
                                            }
                                        />
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-6 flex items-center justify-between gap-4">
                        <p className="text-lg">
                            Total{' '}
                            <strong className="ml-2 text-2xl">
                                {formatPrice(total)}
                            </strong>
                        </p>
                        {hasProblem ? (
                            <Button disabled className="h-11 rounded-full px-8">
                                Checkout
                            </Button>
                        ) : (
                            <Button asChild className="h-11 rounded-full px-8">
                                <Link href={checkout()}>Checkout</Link>
                            </Button>
                        )}
                    </div>
                </>
            )}
        </div>
    );
}
