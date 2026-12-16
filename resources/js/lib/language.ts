import { router } from '@inertiajs/react';
import type { Page } from '@inertiajs/core';
import type { Locale } from '@/lib/translate';

/**
 * Page visits do not reload the HTML document, so update its language here.
 * Screen readers, fonts and Khmer line breaking all depend on it.
 */
export function initializeLanguage(): void {
    if (typeof document === 'undefined') {
        return;
    }

    const apply = ({ detail }: { detail: { page: Page } }): void => {
        document.documentElement.lang = detail.page.props.locale as Locale;
    };

    router.on('navigate', apply);
    // Visits that stay on the same URL only report success.
    router.on('success', apply);
}
