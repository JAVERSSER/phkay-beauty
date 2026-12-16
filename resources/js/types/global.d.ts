import type { Locale } from '@/lib/translate';
import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            locale: Locale;
            auth: Auth;
            cartCount: number;
            /** How many of each variant are in the cart, by variant id. */
            cartQuantities: Record<number, number>;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
