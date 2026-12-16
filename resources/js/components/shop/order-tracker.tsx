import { Check } from 'lucide-react';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/translate';
import { cn } from '@/lib/utils';
import type { Order, OrderStatus } from '@/types';

const steps: OrderStatus[] = ['confirmed', 'packing', 'shipped', 'delivered'];

const labels: Partial<Record<OrderStatus, TranslationKey>> = {
    confirmed: 'Confirmed',
    packing: 'Packing',
    shipped: 'Shipped',
    delivered: 'Delivered',
};

/** How far the order is, and where to follow the parcel. */
export function OrderTracker({
    order,
    paid,
}: {
    order: Pick<Order, 'status' | 'delivery_company' | 'tracking_number'>;
    paid: boolean;
}) {
    const { t } = useTranslation();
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
        </section>
    );
}
