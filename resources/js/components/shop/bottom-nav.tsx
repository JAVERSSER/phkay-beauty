import { Link, usePage } from '@inertiajs/react';
import {
    CircleUserRound,
    House,
    LayoutDashboard,
    NotepadText,
    Search,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { SearchPanel } from '@/components/shop/search-panel';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home, login } from '@/routes';
import { index as adminOrders } from '@/routes/admin/orders';
import { index as orders } from '@/routes/orders';
import { index as products } from '@/routes/products';
import { edit as profile } from '@/routes/profile';

const tabClass = (active: boolean) =>
    cn(
        'flex h-14 w-full min-w-0 flex-col items-center justify-center gap-1 rounded-2xl border-2 text-[11px] leading-tight font-medium whitespace-nowrap focus-visible:outline-2 focus-visible:outline-ring',
        active
            ? 'border-foreground font-semibold text-foreground'
            : 'border-transparent text-muted-foreground',
    );

function TabContent({
    icon: Icon,
    label,
}: {
    icon: LucideIcon;
    label: string;
}) {
    return (
        <>
            <Icon aria-hidden="true" className="size-5 shrink-0" />
            {label}
        </>
    );
}

/** The tabs at the bottom of the screen on phones. Larger screens use the header. */
export function BottomNav() {
    const { t } = useTranslation();
    const { url, props } = usePage();
    const { user } = props.auth;
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const [searchOpen, setSearchOpen] = useState(false);

    const search = new URLSearchParams(url.split('?')[1]).get('q') ?? '';
    const onProducts = isCurrentOrParentUrl(products());

    const linkTab = (
        href: ReturnType<typeof home>,
        icon: LucideIcon,
        label: string,
        active = false,
    ) => (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            className={tabClass(active && !searchOpen)}
        >
            <TabContent icon={icon} label={label} />
        </Link>
    );

    return (
        <nav
            aria-label={t('Bottom menu')}
            className="fixed inset-x-0 bottom-0 z-40 border-t bg-background sm:hidden print:hidden"
        >
            <ul className="grid grid-cols-5 gap-0.5 px-1.5 py-1.5">
                <li>
                    {linkTab(home(), House, t('Home'), isCurrentUrl(home()))}
                </li>
                <li>
                    <Sheet open={searchOpen} onOpenChange={setSearchOpen}>
                        <SheetTrigger
                            className={tabClass(searchOpen || search !== '')}
                        >
                            <TabContent icon={Search} label={t('Search')} />
                        </SheetTrigger>
                        <SheetContent
                            side="top"
                            className="h-dvh p-4"
                            aria-describedby={undefined}
                        >
                            <SheetTitle>{t('Search products')}</SheetTitle>
                            <SearchPanel onLeave={() => setSearchOpen(false)} />
                        </SheetContent>
                    </Sheet>
                </li>
                <li>
                    {linkTab(
                        products(),
                        LayoutDashboard,
                        t('Products'),
                        onProducts && search === '',
                    )}
                </li>
                <li>
                    {linkTab(
                        orders(),
                        NotepadText,
                        t('Orders'),
                        isCurrentOrParentUrl(orders()),
                    )}
                </li>
                <li>
                    {!user
                        ? linkTab(login(), CircleUserRound, t('You'))
                        : user.is_admin
                          ? linkTab(adminOrders(), CircleUserRound, t('Admin'))
                          : linkTab(
                                profile(),
                                CircleUserRound,
                                t('You'),
                                isCurrentOrParentUrl('/settings'),
                            )}
                </li>
            </ul>
        </nav>
    );
}
