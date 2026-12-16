import { useEffect, useState } from 'react';
import { count as countRoute } from '@/routes/products';

/** Wait until a handle rests for a moment before counting. */
const DELAY = 200;

/**
 * How many products match a catalog query, kept up to date while it changes.
 * Null when the count is not known.
 */
export function useProductCount(
    query: Record<string, string>,
    initial: number,
): number | null {
    const url = countRoute.url({ query });
    const [result, setResult] = useState<{ url: string; count: number | null }>(
        { url, count: initial },
    );

    useEffect(() => {
        if (url === result.url) {
            return;
        }

        const request = new AbortController();
        const timer = setTimeout(async () => {
            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });

                if (!response.ok) {
                    throw new Error(`Counting failed: ${response.status}`);
                }

                const { count } = (await response.json()) as { count: number };
                setResult({ url, count });
            } catch {
                if (!request.signal.aborted) {
                    setResult({ url, count: null });
                }
            }
        }, DELAY);

        return () => {
            clearTimeout(timer);
            request.abort();
        };
    }, [url, result.url]);

    return result.count;
}
