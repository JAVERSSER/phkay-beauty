import { cn } from '@/lib/utils';
import type { OrderStatus } from '@/types';

const colors: Record<OrderStatus, string> = {
    pending: 'bg-amber-100 text-amber-900',
    confirmed: 'bg-sky-100 text-sky-900',
    shipped: 'bg-violet-100 text-violet-900',
    delivered: 'bg-emerald-100 text-emerald-900',
    cancelled: 'bg-zinc-200 text-zinc-800',
};

export function OrderStatusBadge({ status }: { status: OrderStatus }) {
    return (
        <span
            className={cn(
                'inline-block rounded-full px-3 py-1 text-xs font-medium capitalize',
                colors[status],
            )}
        >
            {status}
        </span>
    );
}
