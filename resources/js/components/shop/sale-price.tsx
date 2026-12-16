import { useTranslation } from '@/hooks/use-translation';
import { formatPrice } from '@/lib/money';
import type { ProductVariant } from '@/types';

type Priced = Pick<ProductVariant, 'price' | 'original_price'>;

/** How much cheaper it is, in whole percent. Zero when it is not on sale. */
export function discountPercent({ price, original_price }: Priced): number {
    return original_price !== null && original_price > price
        ? Math.round((1 - price / original_price) * 100)
        : 0;
}

/** The price, with the old price crossed out when there is a discount. */
export function SalePrice({ variant }: { variant: Priced }) {
    const { t } = useTranslation();

    return (
        <>
            {formatPrice(variant.price)}
            {variant.original_price !== null &&
                discountPercent(variant) > 0 && (
                    <s className="ml-2 text-sm font-normal text-muted-foreground">
                        <span className="sr-only">
                            {t('Price before the discount:')}{' '}
                        </span>
                        {formatPrice(variant.original_price)}
                    </s>
                )}
        </>
    );
}

export function DiscountBadge({ percent }: { percent: number }) {
    return (
        <span className="rounded-full bg-red-700 px-2.5 py-1 text-xs font-semibold text-white">
            -{percent}%
        </span>
    );
}
