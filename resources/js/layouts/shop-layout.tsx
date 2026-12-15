import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { dashboard, home, login } from '@/routes';
import { index as cart } from '@/routes/cart';
import { index } from '@/routes/products';

export default function ShopLayout({ children }: { children: ReactNode }) {
    const { name, auth, cartCount } = usePage().props;
    const linkClass =
        'rounded-md px-2 py-2 whitespace-nowrap hover:bg-accent sm:px-3';

    return (
        <div className="flex min-h-svh flex-col">
            <header className="border-b">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 font-display text-lg font-bold whitespace-nowrap"
                    >
                        <AppLogoIcon className="size-6 fill-star" />
                        {name}
                    </Link>
                    <nav
                        aria-label="Main"
                        className="flex items-center text-sm font-medium"
                    >
                        <Link href={index()} className={linkClass}>
                            Shop
                        </Link>
                        <Link href={cart()} className={linkClass}>
                            Cart{cartCount > 0 && ` (${cartCount})`}
                        </Link>
                        {auth.user ? (
                            <Link href={dashboard()} className={linkClass}>
                                Account
                            </Link>
                        ) : (
                            <Link href={login()} className={linkClass}>
                                Log in
                            </Link>
                        )}
                    </nav>
                </div>
            </header>
            <main className="flex-1">{children}</main>
            <footer className="mt-20 border-t">
                <p className="mx-auto max-w-6xl px-4 py-8 text-sm text-muted-foreground sm:px-6">
                    {name} is a student project. Products and prices are
                    invented.
                </p>
            </footer>
        </div>
    );
}
