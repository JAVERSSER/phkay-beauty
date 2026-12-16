const usd = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
});

/** Prices are stored in cents: 1250 becomes "$12.50". */
export function formatPrice(cents: number): string {
    return usd.format(cents / 100);
}

/** A shorter price for filters: "$10" instead of "$10.00", but "$7.50". */
export function formatShortPrice(cents: number): string {
    return formatPrice(cents).replace(/\.00$/, '');
}
