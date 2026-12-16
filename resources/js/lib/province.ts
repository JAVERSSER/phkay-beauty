import { translate } from '@/lib/translate';
import type { TranslationKey } from '@/lib/translate';

/** Ignore capitals, and the two ways Khmer keyboards write the same letter. */
const simplify = (text: string) => text.toLowerCase().replaceAll('្ដ', '្ត');

/**
 * Find the province in a place name from the map or an older order, such as
 * "Kandal Province". Returns '' when there is none, so the customer chooses.
 */
export function findProvince(
    provinces: TranslationKey[],
    place: string,
): TranslationKey | '' {
    const text = simplify(place);

    return (
        provinces.find(
            (province) =>
                text.includes(simplify(province)) ||
                text.includes(simplify(translate('km', province))),
        ) ?? ''
    );
}
