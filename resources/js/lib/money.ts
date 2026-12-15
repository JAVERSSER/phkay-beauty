const usd = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
});

/** Prices are stored in cents: 1250 becomes "$12.50". */
export function formatPrice(cents: number): string {
    return usd.format(cents / 100);
}
