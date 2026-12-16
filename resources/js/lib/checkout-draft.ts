const KEY = 'checkout-draft';

/** What the customer typed at checkout. Agreeing to the terms is never kept. */
export type CheckoutDraft = {
    name: string;
    phone: string;
    address: string;
    city: string;
    note: string;
    /** Missing in drafts from before customers could choose. */
    delivery_company?: string;
    contact_telegram: boolean;
    payment_method: string;
};

/**
 * Kept in this browser tab only, and gone when the tab closes. It belongs to
 * one customer, so nobody else who logs in here sees it.
 */
export function readCheckoutDraft(userId: number): CheckoutDraft | null {
    try {
        const stored = JSON.parse(sessionStorage.getItem(KEY) ?? 'null') as
            | (CheckoutDraft & { userId: number })
            | null;

        return stored?.userId === userId ? stored : null;
    } catch {
        // Some browsers block storage. Checkout works without it.
        return null;
    }
}

export function saveCheckoutDraft(userId: number, form: HTMLFormElement): void {
    const data = new FormData(form);
    const text = (name: string) => {
        const value = data.get(name);

        return typeof value === 'string' ? value : '';
    };
    const draft: CheckoutDraft = {
        name: text('name'),
        phone: text('phone'),
        address: text('address'),
        city: text('city'),
        note: text('note'),
        delivery_company: text('delivery_company'),
        contact_telegram: data.has('contact_telegram'),
        payment_method: text('payment_method'),
    };

    try {
        sessionStorage.setItem(KEY, JSON.stringify({ ...draft, userId }));
    } catch {
        // Not remembered, but the form still works.
    }
}

export function clearCheckoutDraft(): void {
    try {
        sessionStorage.removeItem(KEY);
    } catch {
        // Nothing was stored.
    }
}
