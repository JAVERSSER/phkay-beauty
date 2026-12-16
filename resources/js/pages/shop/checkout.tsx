import { Form, Head, usePage } from '@inertiajs/react';
import { ChevronDown, Map, Smartphone, User } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { CheckoutCard } from '@/components/shop/checkout-card';
import {
    CheckoutField,
    checkoutControl,
} from '@/components/shop/checkout-field';
import { CheckoutSteps } from '@/components/shop/checkout-steps';
import { OrderSummary } from '@/components/shop/order-summary';
import { PaymentMethod } from '@/components/shop/payment-method';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useDeliveryLocation } from '@/hooks/use-delivery-location';
import { useTranslation } from '@/hooks/use-translation';
import {
    clearCheckoutDraft,
    readCheckoutDraft,
    saveCheckoutDraft,
} from '@/lib/checkout-draft';
import { findProvince } from '@/lib/province';
import type { TranslationKey } from '@/lib/translate';
import { cn } from '@/lib/utils';
import { privacy, terms } from '@/routes';
import { index as cart } from '@/routes/cart';
import { store } from '@/routes/checkout';
import type { CartLine } from '@/types';

type Props = {
    lines: CartLine[];
    subtotal: number;
    /** In cents, by province. All zero when delivery is free. */
    deliveryFees: Record<string, number>;
    deliveryCompanies: string[];
    provinces: TranslationKey[];
    shipping: { from: string; to: string };
    canPayOnline: boolean;
    lastDelivery: {
        name: string;
        phone: string;
        address: string;
        city: string;
        contact_telegram: boolean;
    } | null;
};

export default function Checkout({
    lines,
    subtotal,
    deliveryFees,
    deliveryCompanies,
    provinces,
    shipping,
    canPayOnline,
    lastDelivery,
}: Props) {
    const { t } = useTranslation();
    const { user } = usePage().props.auth;
    // What was typed before leaving this page, for example to change the cart.
    const [draft] = useState(() => readCheckoutDraft(user.id));
    // The address from the profile comes first, then the one from the last order.
    const saved = user.address ? user : lastDelivery;
    const [address, setAddress] = useState(
        draft?.address ?? saved?.address ?? '',
    );
    const [city, setCity] = useState(() =>
        findProvince(provinces, draft?.city ?? saved?.city ?? ''),
    );

    const deliveryFee = city ? deliveryFees[city] : null;
    const total = subtotal + (deliveryFee ?? 0);

    // Never replace what the customer already typed.
    const locationStatus = useDeliveryLocation(
        saved === null && !draft?.address,
        (place) => {
            setAddress((current) => current || place.address);
            setCity(
                (current) => current || findProvince(provinces, place.city),
            );
        },
    );

    return (
        <div className="mx-auto max-w-6xl px-4 pt-8 sm:px-6">
            <Head title={t('Checkout')} />
            <h1 className="sr-only">{t('Checkout')}</h1>
            <CheckoutSteps current={2} links={{ 'Review bag': cart() }} />

            <Form
                {...store.form()}
                onChange={(event: FormEvent<HTMLFormElement>) =>
                    saveCheckoutDraft(user.id, event.currentTarget)
                }
                onSuccess={clearCheckoutDraft}
                className="mt-10 grid items-start gap-5 md:grid-cols-[3fr_2fr] md:gap-10"
            >
                {({ processing, errors }) => (
                    <>
                        <input type="hidden" name="total" value={total} />
                        <div className="grid gap-5">
                            <p className="rounded-xl border bg-accent/30 p-4 text-muted-foreground">
                                {t('Shipping date:')}{' '}
                                <strong className="text-foreground">
                                    {shipping.from} - {shipping.to}
                                </strong>{' '}
                                {t('(may change)')}
                            </p>

                            <CheckoutCard title={t('Contact information')}>
                                <div className="grid gap-4">
                                    <CheckoutField
                                        id="name"
                                        label={t('Full name')}
                                        icon={User}
                                        error={errors.name}
                                    >
                                        <input
                                            id="name"
                                            name="name"
                                            required
                                            maxLength={255}
                                            autoComplete="name"
                                            placeholder={t('Full name')}
                                            // A new phone customer has their number as name until they choose one.
                                            defaultValue={
                                                draft?.name ??
                                                lastDelivery?.name ??
                                                (user.name === user.phone
                                                    ? ''
                                                    : user.name)
                                            }
                                            className={cn(
                                                checkoutControl,
                                                'pr-12',
                                            )}
                                        />
                                    </CheckoutField>
                                    <CheckoutField
                                        id="phone"
                                        label={t('Phone number')}
                                        icon={Smartphone}
                                        error={errors.phone}
                                    >
                                        <input
                                            id="phone"
                                            name="phone"
                                            type="tel"
                                            required
                                            maxLength={30}
                                            autoComplete="tel"
                                            placeholder={t('Phone number')}
                                            defaultValue={
                                                draft?.phone ??
                                                lastDelivery?.phone ??
                                                user.phone ??
                                                ''
                                            }
                                            className={cn(
                                                checkoutControl,
                                                'pr-12',
                                            )}
                                        />
                                    </CheckoutField>
                                    <label className="flex items-center gap-3">
                                        <input
                                            type="checkbox"
                                            name="contact_telegram"
                                            value="1"
                                            defaultChecked={
                                                draft?.contact_telegram ??
                                                lastDelivery?.contact_telegram
                                            }
                                            className="size-4.5 accent-primary"
                                        />
                                        {t('Contact via Telegram')}
                                    </label>
                                    <CheckoutField
                                        id="address"
                                        label={t(
                                            'House and street, or delivery branch',
                                        )}
                                        icon={Map}
                                        error={errors.address}
                                    >
                                        <input
                                            id="address"
                                            name="address"
                                            required
                                            maxLength={255}
                                            autoComplete="street-address"
                                            placeholder={t(
                                                'House and street, or delivery branch',
                                            )}
                                            value={address}
                                            onChange={(event) =>
                                                setAddress(event.target.value)
                                            }
                                            className={cn(
                                                checkoutControl,
                                                'pr-12',
                                            )}
                                        />
                                    </CheckoutField>
                                    <CheckoutField
                                        id="city"
                                        label={t('City or province')}
                                        icon={ChevronDown}
                                        error={errors.city}
                                    >
                                        <select
                                            id="city"
                                            name="city"
                                            required
                                            value={city}
                                            onChange={(event) =>
                                                setCity(
                                                    findProvince(
                                                        provinces,
                                                        event.target.value,
                                                    ),
                                                )
                                            }
                                            className={cn(
                                                checkoutControl,
                                                'appearance-none pr-12 invalid:text-muted-foreground',
                                            )}
                                        >
                                            <option value="" disabled>
                                                {t('City or province')}
                                            </option>
                                            {provinces.map((province) => (
                                                <option
                                                    key={province}
                                                    value={province}
                                                >
                                                    {t(province)}
                                                </option>
                                            ))}
                                        </select>
                                    </CheckoutField>
                                    {locationStatus !== 'off' && (
                                        <p
                                            role="status"
                                            className="text-sm text-muted-foreground"
                                        >
                                            {locationStatus === 'finding' &&
                                                t('Finding your location...')}
                                            {locationStatus === 'found' &&
                                                t(
                                                    'We filled in your address from your location. Please check it. Map data © OpenStreetMap.',
                                                )}
                                            {locationStatus === 'unavailable' &&
                                                t(
                                                    'We could not find your location. Please type your address.',
                                                )}
                                        </p>
                                    )}
                                    <CheckoutField
                                        id="delivery_company"
                                        label={t('Delivery company')}
                                        icon={ChevronDown}
                                        error={errors.delivery_company}
                                    >
                                        <select
                                            id="delivery_company"
                                            name="delivery_company"
                                            defaultValue={
                                                draft?.delivery_company ?? ''
                                            }
                                            className={cn(
                                                checkoutControl,
                                                'appearance-none pr-12',
                                            )}
                                        >
                                            <option value="">
                                                {t('Any delivery company')}
                                            </option>
                                            {deliveryCompanies.map(
                                                (company) => (
                                                    <option
                                                        key={company}
                                                        value={company}
                                                    >
                                                        {company}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    </CheckoutField>
                                    <CheckoutField
                                        id="note"
                                        label={t(
                                            'Note for the driver (optional)',
                                        )}
                                        error={errors.note}
                                    >
                                        <textarea
                                            id="note"
                                            name="note"
                                            rows={2}
                                            maxLength={500}
                                            defaultValue={draft?.note}
                                            placeholder={t(
                                                'Note for the driver (optional)',
                                            )}
                                            className={cn(
                                                checkoutControl,
                                                'block',
                                            )}
                                        />
                                    </CheckoutField>
                                </div>
                            </CheckoutCard>

                            <CheckoutCard title={t('Payment')}>
                                <PaymentMethod
                                    canPayOnline={canPayOnline}
                                    selected={draft?.payment_method}
                                    error={errors.payment_method}
                                />
                            </CheckoutCard>
                        </div>

                        <div className="md:sticky md:top-6">
                            <CheckoutCard title={t('Order summary')}>
                                <OrderSummary
                                    lines={lines}
                                    total={total}
                                    deliveryFee={deliveryFee}
                                />
                                <label className="mt-2 flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        name="terms"
                                        value="1"
                                        required
                                        className="mt-1 size-4.5 shrink-0 accent-primary"
                                    />
                                    {/* New tabs, so the filled-in form is not lost. */}
                                    <span>
                                        {t('I agree to the')}{' '}
                                        <a
                                            href={terms.url()}
                                            target="_blank"
                                            className="font-medium underline"
                                        >
                                            {t('Terms of Service')}
                                        </a>{' '}
                                        {t('and')}{' '}
                                        <a
                                            href={privacy.url()}
                                            target="_blank"
                                            className="font-medium underline"
                                        >
                                            {t('Privacy Policy')}
                                        </a>
                                    </span>
                                </label>
                                <InputError
                                    className="mt-2"
                                    message={errors.terms}
                                />
                                <InputError
                                    role="alert"
                                    className="mt-2"
                                    message={errors.cart ?? errors.total}
                                />
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="mt-5 h-14 w-full rounded-lg text-base"
                                >
                                    {processing && <Spinner />}
                                    {t('Purchase')}
                                </Button>
                            </CheckoutCard>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}
