import { SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Slider } from '@/components/ui/slider';
import { useIsMobile } from '@/hooks/use-mobile';
import { useProductCount } from '@/hooks/use-product-count';
import { useTranslation } from '@/hooks/use-translation';
import type { Translate } from '@/hooks/use-translation';
import { catalogQuery, noFilters } from '@/lib/catalog';
import type { CatalogFilterValues, PanelFilters } from '@/lib/catalog';
import { formatShortPrice } from '@/lib/money';
import { cn } from '@/lib/utils';
import type { Category } from '@/types';

const priceRanges = [
    { min: '', max: '10' },
    { min: '10', max: '20' },
    { min: '20', max: '' },
];

const pillClass = (active: boolean) =>
    cn(
        'rounded-full border px-4 py-2 text-sm font-medium',
        active
            ? 'border-primary bg-primary text-primary-foreground'
            : 'hover:bg-accent',
    );

const dollars = (amount: number) => formatShortPrice(amount * 100);

/** Describe a price range, such as "$10–$20" or "Up to $10". */
export function priceLabel(
    t: Translate,
    { min, max }: Pick<PanelFilters, 'min' | 'max'>,
): string {
    const price = (amount: string) => dollars(Number(amount));

    if (min && max) {
        return `${price(min)}–${price(max)}`;
    }

    return min
        ? t('From :price', { price: price(min) })
        : t('Up to :price', { price: price(max) });
}

type Props = {
    filters: CatalogFilterValues;
    categories: Category[];
    /** The cheapest and most expensive price in the shop, in whole dollars. */
    priceBounds: { min: number; max: number };
    /** How many products the page shows now. */
    total: number;
    onApply: (filters: PanelFilters) => void;
};

export function CatalogFilters({
    filters,
    categories,
    priceBounds,
    total,
    onApply,
}: Props) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const isMobile = useIsMobile();
    const count = [
        filters.category,
        filters.min || filters.max,
        filters.in_stock,
    ].filter(Boolean).length;

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger asChild>
                <Button variant="outline">
                    <SlidersHorizontal aria-hidden="true" />
                    {t('Filter')}
                    {count > 0 && (
                        <span className="flex size-5 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">
                            {count}
                        </span>
                    )}
                </Button>
            </SheetTrigger>
            <SheetContent
                side={isMobile ? 'bottom' : 'right'}
                aria-describedby={undefined}
                // Do not open the phone keyboard before it is needed.
                onOpenAutoFocus={(event) => event.preventDefault()}
                className={cn(
                    'gap-0 p-0',
                    isMobile && 'max-h-[85dvh] rounded-t-3xl',
                )}
            >
                <SheetTitle className="border-b p-4 text-lg">
                    {t('Filter')}
                </SheetTitle>
                <FilterForm
                    filters={filters}
                    categories={categories}
                    priceBounds={priceBounds}
                    total={total}
                    onApply={(next) => {
                        setOpen(false);
                        onApply(next);
                    }}
                />
            </SheetContent>
        </Sheet>
    );
}

/** Choices are only used after "Show 9 products", so people can pick several. */
function FilterForm({
    filters,
    categories,
    priceBounds,
    total,
    onApply,
}: Props) {
    const { t } = useTranslation();
    const [draft, setDraft] = useState<PanelFilters>({
        category: filters.category,
        min: filters.min,
        max: filters.max,
        in_stock: filters.in_stock,
    });
    const change = (changes: Partial<PanelFilters>) =>
        setDraft((current) => ({ ...current, ...changes }));
    const count = useProductCount(
        catalogQuery({ ...filters, ...draft }),
        total,
    );

    const hasSlider = priceBounds.max > priceBounds.min;
    // Prices in a link can be outside the slider.
    const onSlider = (price: string, whenEmpty: number) =>
        price === ''
            ? whenEmpty
            : Math.min(
                  Math.max(Number(price), priceBounds.min),
                  priceBounds.max,
              );
    const low = onSlider(draft.min, priceBounds.min);
    const high = onSlider(draft.max, priceBounds.max);

    return (
        <form
            className="flex min-h-0 flex-1 flex-col"
            onSubmit={(event) => {
                event.preventDefault();
                onApply(draft);
            }}
        >
            <div className="min-h-0 flex-1 space-y-6 overflow-y-auto p-4">
                <fieldset>
                    <legend className="mb-3 font-semibold">
                        {t('Categories')}
                    </legend>
                    <div className="flex flex-wrap gap-2">
                        {[{ slug: '', name: t('All') }, ...categories].map(
                            ({ slug, name }) => (
                                <button
                                    key={slug}
                                    type="button"
                                    aria-pressed={draft.category === slug}
                                    onClick={() => change({ category: slug })}
                                    className={pillClass(
                                        draft.category === slug,
                                    )}
                                >
                                    {name}
                                </button>
                            ),
                        )}
                    </div>
                </fieldset>

                <fieldset>
                    <legend className="font-semibold">{t('Price')}</legend>
                    {hasSlider && (
                        <>
                            <p className="mt-2 flex justify-between text-sm font-medium tabular-nums">
                                <span>{dollars(low)}</span>
                                <span>{dollars(high)}</span>
                            </p>
                            <div className="px-1">
                                <Slider
                                    min={priceBounds.min}
                                    max={priceBounds.max}
                                    step={1}
                                    minStepsBetweenThumbs={1}
                                    value={[low, high]}
                                    onValueChange={([from, to]) =>
                                        change({
                                            // A handle at the end means "no limit".
                                            min:
                                                from <= priceBounds.min
                                                    ? ''
                                                    : String(from),
                                            max:
                                                to >= priceBounds.max
                                                    ? ''
                                                    : String(to),
                                        })
                                    }
                                    thumbLabels={[
                                        t('Lowest price'),
                                        t('Highest price'),
                                    ]}
                                    valueText={dollars}
                                />
                            </div>
                        </>
                    )}
                    <div className="mt-2 flex flex-wrap gap-2">
                        {priceRanges.map((range) => {
                            const active =
                                draft.min === range.min &&
                                draft.max === range.max;

                            return (
                                <button
                                    key={`${range.min}-${range.max}`}
                                    type="button"
                                    aria-pressed={active}
                                    onClick={() =>
                                        change(
                                            active
                                                ? { min: '', max: '' }
                                                : range,
                                        )
                                    }
                                    className={pillClass(active)}
                                >
                                    {priceLabel(t, range)}
                                </button>
                            );
                        })}
                    </div>
                </fieldset>

                <label className="flex items-center gap-3 font-medium">
                    <input
                        type="checkbox"
                        checked={draft.in_stock}
                        onChange={(event) =>
                            change({ in_stock: event.target.checked })
                        }
                        className="size-5 accent-primary"
                    />
                    {t('In stock only')}
                </label>
            </div>
            <div className="grid grid-cols-2 gap-3 border-t p-4">
                <Button
                    type="button"
                    variant="outline"
                    size="lg"
                    onClick={() => onApply(noFilters)}
                >
                    {t('Clear filters')}
                </Button>
                <Button
                    type="submit"
                    size="lg"
                    disabled={count === 0}
                    className="tabular-nums"
                >
                    {count === null
                        ? t('Show products')
                        : count === 0
                          ? t('No products')
                          : t(
                                count === 1
                                    ? 'Show :count product'
                                    : 'Show :count products',
                                { count },
                            )}
                </Button>
            </div>
        </form>
    );
}
