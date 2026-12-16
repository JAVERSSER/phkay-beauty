import { useEffect, useEffectEvent, useRef, useState } from 'react';
import { SEARCH_DELAY, SearchInput } from '@/components/shop/search-input';

type Props = {
    /** The search the page shows now. */
    value: string;
    onSearch: (q: string) => void;
    className?: string;
};

/** Filters the product page while the customer types. */
export function CatalogSearch({ value, onSearch, className }: Props) {
    const [text, setText] = useState(value);
    const requested = useRef(value);

    // Follow changes made elsewhere, such as "Clear filters", but leave the
    // text alone when the page only caught up with this field.
    useEffect(() => {
        if (value !== requested.current) {
            requested.current = value;
            setText(value);
        }
    }, [value]);

    const search = useEffectEvent((q: string) => {
        if (q !== requested.current) {
            requested.current = q;
            onSearch(q);
        }
    });

    useEffect(() => {
        const timer = setTimeout(() => search(text.trim()), SEARCH_DELAY);

        return () => clearTimeout(timer);
    }, [text]);

    return (
        <SearchInput
            value={text}
            onChange={(event) => setText(event.target.value)}
            className={className}
        />
    );
}
