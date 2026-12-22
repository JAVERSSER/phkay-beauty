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
            /** Real products are on sale, so the shop may say it is official. */
            official: boolean;
            locale: Locale;
            /** On /admin, which has its own login. Elsewhere the shop's login. */
            adminArea: boolean;
            auth: Auth;
            cartCount: number;
            /** How many of each variant are in the cart, by variant id. */
            cartQuantities: Record<number, number>;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
