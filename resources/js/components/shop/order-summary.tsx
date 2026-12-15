import { formatPrice } from '@/lib/money';

type Line = {
    product_name: string;
    variant_name: string;
    price: number;
    quantity: number;
};

export function OrderSummary({
    lines,
    total,
}: {
    lines: Line[];
    total: number;
}) {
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
            <p className="flex justify-between py-4 text-lg font-semibold">
                <span>Total</span>
                <span>{formatPrice(total)}</span>
            </p>
        </div>
    );
}
