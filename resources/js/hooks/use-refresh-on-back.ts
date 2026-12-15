import { router } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * The browser's back button shows a page as it was saved, with the old cart.
 * Ask the server for the current one as soon as the saved page is back.
 */
export function useRefreshOnBack(): void {
    useEffect(() => {
        let wentBack = false;
        const onPopState = () => {
            wentBack = true;
        };

        window.addEventListener('popstate', onPopState);
        const stopListening = router.on('navigate', () => {
            if (wentBack) {
                wentBack = false;
                router.reload();
            }
        });

        return () => {
            window.removeEventListener('popstate', onPopState);
            stopListening();
        };
    }, []);
}
