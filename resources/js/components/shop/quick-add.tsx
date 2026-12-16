import { router, usePage } from '@inertiajs/react';
import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { formatPrice } from '@/lib/money';
import { destroy, store, update } from '@/routes/cart';
import type { ProductCardData } from '@/types';

/** - and + buttons on a product card. They change the cart right away. */
export function QuickAdd({ product }: { product: ProductCardData }) {
    const { t } = useTranslation();
    const { cartQuantities } = usePage().props;
    const [busy, setBusy] = useState(false);
    const { variants } = product;
    const [selectedId, setSelectedId] = useState(
        () =>
            (
                variants.find(({ id }) => cartQuantities[id]) ??
                variants.find(({ stock }) => stock > 0)
            )?.id,
    );
    const selected = variants.find(({ id }) => id === selectedId);

    // Sold out, and nothing in the cart to take away.
    if (!selected) {
        return null;
    }

    const inCart = cartQuantities[selected.id] ?? 0;

    const options = {
        preserveScroll: true,
        preserveState: true,
        // Product pages loaded ahead of time still show the old cart.
        invalidateCacheTags: 'cart',
        onStart: () => setBusy(true),
        onFinish: () => setBusy(false),
        onError: (errors: Record<string, string>) => {
            toast.error(Object.values(errors)[0]);
        },
    };

    const addOne = () => {
        if (inCart === 0) {
            router.post(
                store(),
                { variant_id: selected.id, quantity: 1 },
                options,
            );
        } else {
            router.patch(
                update(selected.id),
                { quantity: inCart + 1 },
                options,
            );
        }
    };

    const takeOne = () => {
        // Jump straight to what is left if stock dropped.
        const quantity = Math.min(inCart - 1, selected.stock);

        if (quantity < 1) {
            router.delete(destroy(selected.id), options);
        } else {
            router.patch(update(selected.id), { quantity }, options);
        }
    };

    return (
        <div className="mt-auto grid gap-2 pt-3">
            {variants.length > 1 && (
                <select
                    aria-label={`${t('Choose an option')}: ${product.name}`}
                    value={selected.id}
                    disabled={busy}
                    onChange={(event) =>
                        setSelectedId(Number(event.target.value))
                    }
                    className="h-9 w-full min-w-0 rounded-md border bg-background px-2 text-sm"
                >
                    {variants.map(({ id, name, price, stock }) => (
                        <option
                            key={id}
                            value={id}
                            disabled={stock === 0 && !cartQuantities[id]}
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
                    disabled={busy || inCart === 0}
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
                    disabled={busy || inCart >= selected.stock}
                    onClick={addOne}
                >
                    <Plus />
                </Button>
            </div>
        </div>
    );
}
