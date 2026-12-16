import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { useCart } from '@/hooks/use-cart';
import { useTranslation } from '@/hooks/use-translation';
import { formatPrice } from '@/lib/money';
import type { ProductCardData } from '@/types';

/** - and + buttons on a product card. They change the cart right away. */
export function QuickAdd({ product }: { product: ProductCardData }) {
    const { t } = useTranslation();
    const { quantities, setQuantity } = useCart();
    const { variants } = product;
    const [selectedId, setSelectedId] = useState(
        () =>
            (
                variants.find(({ id }) => quantities[id]) ??
                variants.find(({ stock }) => stock > 0)
            )?.id,
    );
    const selected = variants.find(({ id }) => id === selectedId);

    // Sold out, and nothing in the cart to take away.
    if (!selected) {
        return null;
    }

    const inCart = quantities[selected.id] ?? 0;

    const addOne = () => setQuantity(selected.id, inCart + 1);

    // Jump straight to what is left if stock dropped.
    const takeOne = () =>
        setQuantity(selected.id, Math.min(inCart - 1, selected.stock));

    return (
        <div className="mt-auto grid gap-2 pt-3">
            {variants.length > 1 && (
                <select
                    aria-label={`${t('Choose an option')}: ${product.name}`}
                    value={selected.id}
                    onChange={(event) =>
                        setSelectedId(Number(event.target.value))
                    }
                    className="h-9 w-full min-w-0 rounded-md border bg-background px-2 text-sm"
                >
                    {variants.map(({ id, name, price, stock }) => (
                        <option
                            key={id}
                            value={id}
                            disabled={stock === 0 && !quantities[id]}
                        >
                            {name}, {formatPrice(price)}
                        </option>
                    ))}
                </select>
            )}
            <div className="flex items-center justify-between rounded-full border p-1">
                <Button
                    variant="ghost"
                    size="icon"
                    className="rounded-full"
                    aria-label={t('One less :product', {
                        product: product.name,
                    })}
                    disabled={inCart === 0}
                    onClick={takeOne}
                >
                    <Minus />
                </Button>
                <span aria-live="polite" className="font-medium">
                    {inCart}
                </span>
                <Button
                    size="icon"
                    className="rounded-full"
                    aria-label={t('One more :product', {
                        product: product.name,
                    })}
                    disabled={inCart >= selected.stock}
                    onClick={addOne}
                >
                    <Plus />
                </Button>
            </div>
        </div>
    );
}
