import { Head, Link, usePage } from '@inertiajs/react';
import { Minus, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { CheckoutSteps } from '@/components/shop/checkout-steps';
import { ProductArt } from '@/components/shop/product-art';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/money';
import { create as checkout } from '@/routes/checkout';
import { index, show } from '@/routes/products';
import type { CartLine } from '@/types';
import { useCart } from '@/hooks/use-cart';
import { useTranslation } from '@/hooks/use-translation';

type Props = {
    lines: CartLine[];
    /** In cents. */
    delivery: {
        free_from: number;
        free_products: number;
        fee_phnom_penh: number;
        fee_province: number;
    };
};

export default function Cart({ lines: savedLines, delivery: rules }: Props) {
    const { t } = useTranslation();
    const { errors } = usePage().props;
    const { quantities, setQuantity } = useCart();

    // Recalculated here, so the prices change together with the quantity.
    const lines = savedLines
        .map((line) => ({
            ...line,
            quantity: quantities[line.variant_id] ?? line.quantity,
        }))
        .filter(({ quantity }) => quantity > 0);
    const subtotal = lines.reduce(
        (sum, { price, quantity }) => sum + price * quantity,
        0,
    );
    // The same rule as DeliveryFee::isFree() on the server.
    const delivery = {
        ...rules,
        free:
            subtotal >= rules.free_from ||
            new Set(lines.map(({ slug }) => slug)).size >= rules.free_products,
    };
    const hasProblem = lines.some(({ quantity, stock }) => quantity > stock);

    const remove = (line: CartLine) => setQuantity(line.variant_id, 0);

    // Jump straight to what is left if stock dropped.
    const oneLess = ({ quantity, stock }: CartLine) =>
        Math.min(quantity - 1, stock);

    const takeOne = (line: CartLine) =>
        setQuantity(line.variant_id, oneLess(line));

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
            <InputError role="alert" className="mt-4" message={errors.cart} />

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
                                    photos={line.photos}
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
                                                line.quantity >= line.stock
                                            }
                                            onClick={() =>
                                                setQuantity(
                                                    line.variant_id,
                                                    line.quantity + 1,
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
                            <dd>
                                {delivery.free
                                    ? formatPrice(0)
                                    : t(
                                          ':phnom_penh in Phnom Penh, :province in other provinces',
                                          {
                                              phnom_penh: formatPrice(
                                                  delivery.fee_phnom_penh,
                                              ),
                                              province: formatPrice(
                                                  delivery.fee_province,
                                              ),
                                          },
                                      )}
                            </dd>
                        </div>
                    </dl>
                    <p
                        role="status"
                        className="mt-4 rounded-xl bg-accent px-4 py-3 text-sm"
                    >
                        {delivery.free
                            ? t('You get free delivery anywhere in Cambodia.')
                            : t(
                                  'Free delivery from :amount, or with :count different products. Add :missing more to get it.',
                                  {
                                      amount: formatPrice(delivery.free_from),
                                      count: delivery.free_products,
                                      missing: formatPrice(
                                          delivery.free_from - subtotal,
                                      ),
                                  },
                              )}
                    </p>
                    {/* Stays in view while scrolling, above the bottom menu on phones. */}
                    <div className="sticky bottom-[calc(4.25rem+1px+var(--inset-bottom))] z-30 -mx-4 mt-4 flex items-center justify-between gap-4 border-t bg-background px-4 py-3 sm:static sm:mx-0 sm:px-0 sm:py-4">
                        <p className="text-lg">
                            {delivery.free ? t('Total') : t('Subtotal')}{' '}
                            <strong className="ml-2 text-2xl">
                                {formatPrice(subtotal)}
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
