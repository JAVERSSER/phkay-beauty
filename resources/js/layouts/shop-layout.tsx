import { Link, usePage } from '@inertiajs/react';
import {
    LayoutDashboard,
    Package,
    ShoppingCart,
    Store,
    User,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { BottomNav } from '@/components/shop/bottom-nav';
import { QuickCheckout } from '@/components/shop/quick-checkout';
import { cn } from '@/lib/utils';
import { home, login } from '@/routes';
import { index as adminOrders } from '@/routes/admin/orders';
import { index as cart } from '@/routes/cart';
import { index as orders } from '@/routes/orders';
import { index } from '@/routes/products';
import { edit as profile } from '@/routes/profile';
import { useRefreshOnBack } from '@/hooks/use-refresh-on-back';
import { useCart } from '@/hooks/use-cart';
import { useTranslation } from '@/hooks/use-translation';

type NavLinkProps = {
    href: ComponentProps<typeof Link>['href'];
    icon: LucideIcon;
    label: string;
    count?: number;
    className?: string;
};

const navItemClass =
    'relative rounded-full p-2.5 hover:bg-neutral-200 dark:hover:bg-neutral-700';

/** On phones these are in the bottom menu, so the header keeps only the cart. */
const desktopOnly = 'max-sm:hidden';

/** Shows only the icon; the label is for screen readers and the tooltip. */
function NavLink({
    href,
    icon: Icon,
    label,
    count = 0,
    className,
}: NavLinkProps) {
    return (
        <Link
            href={href}
            aria-label={count > 0 ? `${label} (${count})` : label}
            data-tooltip={label}
            className={cn(navItemClass, className)}
        >
            <Icon aria-hidden="true" className="size-5" />
            {count > 0 && (
                <span
                    aria-hidden="true"
                    className="absolute top-0.5 right-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-none font-semibold text-primary-foreground"
                >
                    {count > 99 ? '99+' : count}
                </span>
            )}
        </Link>
    );
}

export default function ShopLayout({ children }: { children: ReactNode }) {
    const { t } = useTranslation();
    const { name, official, auth } = usePage().props;
    const { count: cartCount } = useCart();
    useRefreshOnBack();

    return (
        <div className="flex min-h-svh flex-col max-sm:pb-[4.5rem] print:block print:pb-0">
            <header className="border-b print:hidden">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                    <Link
                        href={home()}
                        className="flex items-center gap-2 font-display text-lg font-bold whitespace-nowrap"
                    >
                        <AppLogoIcon className="size-6 fill-star" />
                        {name}
                    </Link>
                    <nav
                        aria-label={t('Main')}
                        className="flex items-center gap-1"
                    >
                        <NavLink
                            href={index()}
                            icon={Store}
                            label={t('Shop')}
                            className={desktopOnly}
                        />
                        <NavLink
                            href={cart()}
                            icon={ShoppingCart}
                            label={t('Cart')}
                            count={cartCount}
                        />
                        {auth.user ? (
                            <>
                                <NavLink
                                    href={orders()}
                                    icon={Package}
                                    label={t('Orders')}
                                    className={desktopOnly}
                                />
                                {auth.user.is_admin ? (
                                    <NavLink
                                        href={adminOrders()}
                                        icon={LayoutDashboard}
                                        label={t('Admin')}
                                        className={desktopOnly}
                                    />
                                ) : (
                                    <NavLink
                                        href={profile()}
                                        icon={User}
                                        label={t('Profile')}
                                        className={desktopOnly}
                                    />
                                )}
                            </>
                        ) : (
                            <NavLink
                                href={login()}
                                icon={User}
                                label={t('Log in')}
                                className={desktopOnly}
                            />
                        )}
                    </nav>
                </div>
            </header>
            <main className="flex-1">{children}</main>
            <footer className="mt-20 border-t print:hidden">
                <p className="mx-auto max-w-6xl px-4 py-8 text-sm text-muted-foreground sm:px-6">
                    {official
                        ? t(':name official store', { name })
                        : t(
                              ':name is a student project. Products and prices are invented.',
                              { name },
                          )}
                </p>
            </footer>
            <QuickCheckout />
            <BottomNav />
        </div>
    );
}
