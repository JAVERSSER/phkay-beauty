import { Check } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/translate';
import { formatDate } from '@/lib/date';
import { cn } from '@/lib/utils';
import type { Order, OrderStatus, OrderUpdate } from '@/types';

const steps: OrderStatus[] = ['confirmed', 'packing', 'shipped', 'delivered'];

const labels: Partial<Record<OrderStatus, TranslationKey>> = {
    confirmed: 'Confirmed',
    packing: 'Packing',
    shipped: 'Shipped',
    delivered: 'Delivered',
};

const updateLabels: Partial<Record<OrderStatus, TranslationKey>> = {
    confirmed: 'Order confirmed',
    packing: 'We are packing your order',
    shipped: 'Handed to the courier',
    delivered: 'Delivered to you',
};

/** How far the order is, and where to follow the parcel. */
export function OrderTracker({
    order,
    paid,
    timeline = [],
}: {
    order: Pick<Order, 'status' | 'delivery_company' | 'tracking_number'>;
    paid: boolean;
    timeline?: OrderUpdate[];
}) {
    const { t, locale } = useTranslation();
    const updates = timeline
        .filter(
            (entry) =>
                entry.location || (entry.status && updateLabels[entry.status]),
        )
        .reverse();
    const current = steps.indexOf(order.status);

    return (
        <section aria-label={t('Order tracking')} className="mt-8">
            <ol className="grid grid-cols-4">
                {steps.map((step, position) => {
                    const done = position <= current;

                    return (
                        <li
                            key={step}
                            aria-current={
                                position === current ? 'step' : undefined
                            }
                            className={cn(
                                'relative text-center text-sm',
                                done ? 'font-medium' : 'text-muted-foreground',
                            )}
                        >
                            {position > 0 && (
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'absolute top-4 right-1/2 h-0.5 w-full',
                                        done ? 'bg-primary' : 'bg-border',
                                    )}
                                />
                            )}
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'relative z-10 mx-auto mb-2 flex size-8 items-center justify-center rounded-full border-2 bg-background',
                                    done &&
                                        'border-primary bg-primary text-primary-foreground',
                                )}
                            >
                                {done ? (
                                    <Check className="size-4" />
                                ) : (
                                    position + 1
                                )}
                            </span>
                            {step === 'confirmed' && paid
                                ? t('Paid')
                                : t(labels[step] ?? 'Confirmed')}
                        </li>
                    );
                })}
            </ol>
            {(order.delivery_company || order.tracking_number) && (
                <dl className="mt-6 flex flex-wrap gap-x-8 gap-y-2 rounded-xl border p-4">
                    {order.delivery_company && (
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                {t('Delivery company')}
                            </dt>
                            <dd className="font-medium">
                                {order.delivery_company}
                            </dd>
                        </div>
                    )}
                    {order.tracking_number && (
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                {t('Tracking number')}
                            </dt>
                            <dd className="font-medium wrap-anywhere select-all">
                                {order.tracking_number}
                            </dd>
                        </div>
                    )}
                </dl>
            )}
            {updates.length > 0 && (
                <div className="mt-6">
                    <h2 className="font-display text-xl font-bold">
                        {t('Delivery updates')}
                    </h2>
                    <ol className="mt-3 space-y-4 border-l-2 pl-5">
                        {updates.map((entry, position) => (
                            <li key={entry.id} className="relative">
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'absolute top-1.5 -left-[1.6rem] size-3 rounded-full border-2 bg-background',
                                        position === 0 &&
                                            'border-primary bg-primary',
                                    )}
                                />
                                <p
                                    className={cn(
                                        position === 0
                                            ? 'font-medium'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {entry.location ??
                                        (entry.status &&
                                            t(updateLabels[entry.status]!))}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {formatDate(entry.created_at, locale)}
                                </p>
                            </li>
                        ))}
                    </ol>
                </div>
            )}
        </section>
    );
}
