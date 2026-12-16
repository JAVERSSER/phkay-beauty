import { useSyncExternalStore } from 'react';

export type ResolvedAppearance = 'light' | 'dark';

/** The site is light or dark like the visitor's device. */
const darkDevice = (): MediaQueryList | null =>
    typeof window === 'undefined'
        ? null
        : window.matchMedia('(prefers-color-scheme: dark)');

const subscribe = (callback: () => void) => {
    const query = darkDevice();
    query?.addEventListener('change', callback);

    return () => query?.removeEventListener('change', callback);
};

const isDark = (): boolean => darkDevice()?.matches ?? false;

export function initializeTheme(): void {
    if (typeof document === 'undefined') {
        return;
    }

    const apply = (): void => {
        document.documentElement.classList.toggle('dark', isDark());
        document.documentElement.style.colorScheme = isDark()
            ? 'dark'
            : 'light';
    };

    apply();
    subscribe(apply);
}

export function useAppearance(): {
    readonly resolvedAppearance: ResolvedAppearance;
} {
    const dark = useSyncExternalStore(subscribe, isDark, () => false);

    return { resolvedAppearance: dark ? 'dark' : 'light' };
}
