import { Search } from 'lucide-react';
import type { ComponentProps } from 'react';
import { Input } from '@/components/ui/input';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** Wait this long after the last key press before searching. */
export const SEARCH_DELAY = 250;

/** A search field without a button: results follow what is typed. */
export function SearchInput({ className, ...props }: ComponentProps<'input'>) {
    const { t } = useTranslation();

    return (
        <form
            role="search"
            className={cn('relative', className)}
            onSubmit={(event) => {
                event.preventDefault();

                // "Search" on a phone keyboard only has to hide the keyboard.
                if (document.activeElement instanceof HTMLElement) {
                    document.activeElement.blur();
                }
            }}
        >
            <Search
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                type="search"
                enterKeyHint="search"
                autoComplete="off"
                maxLength={100}
                placeholder={t('Search by name')}
                aria-label={t('Search products')}
                className="pl-9"
                {...props}
            />
        </form>
    );
}
