import { router, usePage } from '@inertiajs/react';
import { useSyncExternalStore } from 'react';
import { toast } from 'sonner';
import { useTranslation } from '@/hooks/use-translation';
import { destroy, update } from '@/routes/cart';

type Quantities = Record<number, number>;

/**
 * Changes the server has not confirmed yet, by variant id. They are shown right
 * away, on every part of the page, and replaced when someone clicks again.
 */
let unsaved: Quantities = {};
let saving = false;
const listeners = new Set<() => void>();

function setUnsaved(quantities: Quantities): void {
    unsaved = quantities;
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

/** Saves one change at a time, so an older one can never arrive last. */
function save(failedMessage: string): void {
    const id = Number(Object.keys(unsaved)[0]);

    if (saving || !id) {
        return;
    }

    saving = true;
    const quantity = unsaved[id];
    const { pathname } = window.location;
    let saved = false;
    let message = failedMessage;

    const done = () => {
        // Keep a newer number that was chosen in the meantime.
        if (!saved || unsaved[id] === quantity) {
            const { [id]: _, ...rest } = unsaved;
            setUnsaved(rest);
        }

        saving = false;
        save(failedMessage);
    };

    const options = {
        async: true,
        showProgress: false,
        preserveScroll: true,
        preserveState: true,
        // Product pages loaded ahead of time still show the old cart.
        invalidateCacheTags: 'cart',
        onSuccess: () => {
            saved = true;
        },
        onError: (errors: Record<string, string>) => {
            message = Object.values(errors)[0] ?? failedMessage;
        },
        onFinish: () => {
            if (!saved) {
                toast.error(message);
            }

            // Another page was opened while saving. It may show the old cart.
            if (window.location.pathname !== pathname) {
                router.reload({ onFinish: done });
            } else {
                done();
            }
        },
    };

    if (quantity < 1) {
        router.delete(destroy(id), options);
    } else {
        router.patch(update(id), { quantity }, options);
    }
}

/** The cart as the customer sees it, including changes still being saved. */
export function useCart() {
    const { t } = useTranslation();
    const { cartQuantities } = usePage().props;
    const changes = useSyncExternalStore(
        subscribe,
        () => unsaved,
        () => unsaved,
    );
    const quantities: Quantities = { ...cartQuantities, ...changes };

    return {
        quantities,
        count: Object.values(quantities).reduce((sum, n) => sum + n, 0),
        /** 0 removes the item. */
        setQuantity: (variantId: number, quantity: number) => {
            setUnsaved({ ...unsaved, [variantId]: quantity });
            save(t('Your cart could not be saved. Please try again.'));
        },
    };
}
