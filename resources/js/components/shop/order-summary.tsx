import { formatPrice } from '@/lib/money';
import { useTranslation } from '@/hooks/use-translation';

type Line = {
    product_name: string;
    variant_name: string;
    price: number;
    quantity: number;
};

export function OrderSummary({
    lines,
    total,
    deliveryFee,
}: {
    lines: Line[];
    /** In cents, with delivery. */
    total: number;
    /** Null until the province is chosen. */
    deliveryFee: number | null;
}) {
    const { t } = useTranslation();
    return (
        <div>
            <ul className="divide-y border-y">
                {lines.map((line) => (
                    <li
                        key={`${line.product_name}-${line.variant_name}`}
                        className="flex justify-between gap-4 py-3"
                    >
                        <span>
                            {line.product_name}
                            <span className="block text-sm text-muted-foreground">
                                {line.variant_name} × {line.quantity}
                            </span>
                        </span>
                        <span>{formatPrice(line.price * line.quantity)}</span>
                    </li>
                ))}
            </ul>
            <div className="space-y-2 border-b py-4">
                <p className="flex justify-between">
                    <span className="text-muted-foreground">
                        {t('Subtotal')}
                    </span>
                    <span>{formatPrice(total - (deliveryFee ?? 0))}</span>
                </p>
                <p className="flex justify-between">
                    <span className="text-muted-foreground">
                        {t('Delivery fee')}
                    </span>
                    <span>
                        {deliveryFee === null
                            ? t('Choose a province')
                            : formatPrice(deliveryFee)}
                    </span>
                </p>
            </div>
            <p className="flex justify-between py-4 text-lg font-semibold">
                <span>{t('Total')}</span>
                <span>{formatPrice(total)}</span>
            </p>
        </div>
    );
}
