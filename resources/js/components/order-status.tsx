import { cn } from '@/lib/utils';
import type { TranslationKey } from '@/lib/translate';
import type { OrderStatus } from '@/types';
import { useTranslation } from '@/hooks/use-translation';

const labels: Record<OrderStatus, TranslationKey> = {
    pending: 'Pending',
    confirmed: 'Confirmed',
    packing: 'Packing',
    shipped: 'Shipped',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
};

const colors: Record<OrderStatus, string> = {
    pending: 'bg-amber-100 text-amber-900',
    confirmed: 'bg-sky-100 text-sky-900',
    packing: 'bg-orange-100 text-orange-900',
    shipped: 'bg-violet-100 text-violet-900',
    delivered: 'bg-emerald-100 text-emerald-900',
    cancelled: 'bg-zinc-200 text-zinc-800',
};

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
    const { t } = useTranslation();
    return (
        <span
            className={cn(
                'inline-block rounded-full px-3 py-1 text-xs font-medium',
                colors[status],
            )}
        >
            {t(labels[status])}
        </span>
    );
}
