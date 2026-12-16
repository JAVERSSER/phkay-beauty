import { Head, Link, router, usePage } from '@inertiajs/react';
import { Minus, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { CheckoutSteps } from '@/components/shop/checkout-steps';
import { ProductArt } from '@/components/shop/product-art';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/money';
import { destroy, update } from '@/routes/cart';
import { create as checkout } from '@/routes/checkout';
import { index, show } from '@/routes/products';
import type { CartLine } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    lines: CartLine[];
    /** In cents, like the delivery fee. */
    subtotal: number;
    deliveryFee: number;
};

export default function Cart({ lines, subtotal, deliveryFee }: Props) {
    const { t } = useTranslation();
    const { errors } = usePage().props;
    const [busy, setBusy] = useState(false);
    const hasProblem = lines.some(({ quantity, stock }) => quantity > stock);

    const options = {
        preserveScroll: true,
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
    };

    const remove = (line: CartLine) =>
        router.delete(destroy(line.variant_id), options);

    // Jump straight to what is left if stock dropped.
    const oneLess = ({ quantity, stock }: CartLine) =>
        Math.min(quantity - 1, stock);

    const takeOne = (line: CartLine) => {
        const quantity = oneLess(line);

        if (quantity < 1) {
            remove(line);
        } else {
            router.patch(update(line.variant_id), { quantity }, options);
        }
    };

    return (
        <div className="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
            <Head title={t('Cart')} />
            {lines.length > 0 && (
                <div className="mb-10">
                    <CheckoutSteps
                        current={1}
                        links={hasProblem ? {} : { Purchase: checkout() }}
                    />
                </div>
            )}
            <h1 className="font-display text-4xl font-bold">
                {t('Your cart')}
            </h1>
            <InputError
                role="alert"
                className="mt-4"
                message={errors.cart ?? errors.quantity}
            />

            {lines.length === 0 ? (
                <div className="py-16 text-center">
                    <p className="text-lg font-medium">
                        {t('Your cart is empty.')}
                    </p>
                    <Button asChild className="mt-4 rounded-full">
                        <Link href={index()}>{t('Browse products')}</Link>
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
                                        {t(':price each', {
                                            price: formatPrice(line.price),
                                        })}
                                    </p>
                                    <div className="mt-3 flex items-center gap-2">
                                        <Button
                                            variant="outline"
                                            size="icon"
                                            aria-label={
                                                oneLess(line) < 1
                                                    ? t('Remove :product', {
                                                          product:
                                                              line.product_name,
                                                      })
                                                    : t('One less :product', {
                                                          product:
                                                              line.product_name,
                                                      })
                                            }
                                            disabled={busy}
                                            onClick={() => takeOne(line)}
                                        >
                                            {oneLess(line) < 1 ? (
                                                <Trash2 />
                                            ) : (
                                                <Minus />
                                            )}
                                        </Button>
                                        <span className="w-8 text-center">
                                            {line.quantity}
                                        </span>
                                        <Button
                                            variant="outline"
                                            size="icon"
                                            aria-label={t('One more :product', {
                                                product: line.product_name,
                                            })}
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
                                            aria-label={t('Remove :product', {
                                                product: line.product_name,
                                            })}
                                            disabled={busy}
                                            onClick={() => remove(line)}
                                        >
                                            {t('Remove')}
                                        </Button>
                                    </div>
                                    {line.quantity > line.stock && (
                                        <InputError
                                            className="mt-2"
                                            message={
                                                line.stock === 0
                                                    ? t(
                                                          'This just sold out. Please remove it.',
                                                      )
                                                    : t(
                                                          'Only :count left. Please lower the quantity.',
                                                          { count: line.stock },
                                                      )
                                            }
                                        />
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                    <dl className="mt-6 space-y-2">
                        <div className="flex justify-between">
                            <dt className="text-muted-foreground">
                                {t('Subtotal')}
                            </dt>
                            <dd>{formatPrice(subtotal)}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-muted-foreground">
                                {t('Delivery fee')}
                            </dt>
                            <dd>{formatPrice(deliveryFee)}</dd>
                        </div>
                    </dl>
                    {/* Stays in view while scrolling, above the bottom menu on phones. */}
                    <div className="sticky bottom-[calc(4.25rem+1px)] z-30 -mx-4 mt-4 flex items-center justify-between gap-4 border-t bg-background px-4 py-3 sm:static sm:mx-0 sm:px-0 sm:py-4">
                        <p className="text-lg">
                            {t('Total')}{' '}
                            <strong className="ml-2 text-2xl">
                                {formatPrice(subtotal + deliveryFee)}
                            </strong>
                        </p>
                        {hasProblem ? (
                            <Button disabled className="h-11 rounded-full px-8">
                                {t('Checkout')}
                            </Button>
                        ) : (
                            <Button asChild className="h-11 rounded-full px-8">
                                <Link href={checkout()}>{t('Checkout')}</Link>
                            </Button>
                        )}
                    </div>
                </>
            )}
        </div>
    );
}
