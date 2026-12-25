import { Link } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useCart } from '@/hooks/use-cart';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { home } from '@/routes';
import { index as cart } from '@/routes/cart';
import { create as checkout } from '@/routes/checkout';
import { index as products } from '@/routes/products';

/**
 * Go to checkout from any page with products. It stays at the bottom of the
 * screen, and on phones above the bottom menu.
 */
export function QuickCheckout() {
    const { t } = useTranslation();
    const { count: cartCount } = useCart();
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const isShopping = isCurrentUrl(home()) || isCurrentOrParentUrl(products());

    if (cartCount === 0 || !isShopping) {
        return null;
    }

    return (
        <div
            // app.css looks for this, to move messages above the bar.
            data-quick-checkout
            className="sticky bottom-[calc(4.25rem+1px+var(--inset-bottom))] z-30 border-t bg-background px-4 py-2 sm:bottom-0 sm:px-6 print:hidden"
        >
            <div className="mx-auto flex max-w-xl gap-3">
                <Button asChild className="h-14 flex-1 rounded-2xl text-lg">
                    <Link href={checkout()}>{t('Quick Checkout')}</Link>
                </Button>
                <Button
                    asChild
                    variant="outline"
                    className="relative size-14 rounded-2xl"
                >
                    <Link
                        href={cart()}
                        aria-label={`${t('Cart')} (${cartCount})`}
                    >
                        <ShoppingCart aria-hidden="true" className="size-6" />
                        <span
                            aria-hidden="true"
                            className="absolute -top-1.5 -right-1.5 flex h-6 min-w-6 items-center justify-center rounded-full bg-red-700 px-1.5 text-xs leading-none font-semibold text-white"
                        >
                            {cartCount > 99 ? '99+' : cartCount}
                        </span>
                    </Link>
                </Button>
            </div>
        </div>
    );
}
