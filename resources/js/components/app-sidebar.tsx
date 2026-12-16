import { Link, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    Package,
    Receipt,
    Star,
    Store,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { home } from '@/routes';
import { index as adminOrders } from '@/routes/admin/orders';
import { index as adminProducts } from '@/routes/admin/products';
import { index as adminReviews } from '@/routes/admin/reviews';
import { index as adminUsers } from '@/routes/admin/users';
import { index as orders } from '@/routes/orders';
import type { NavItem } from '@/types';

const adminNavItems: NavItem[] = [
    { title: 'Orders', href: adminOrders(), icon: ClipboardList },
    { title: 'Products', href: adminProducts(), icon: Package },
    { title: 'Reviews', href: adminReviews(), icon: Star },
    { title: 'Users', href: adminUsers(), icon: Users },
];

const shopNavItems: NavItem[] = [
    { title: 'View shop', href: home(), icon: Store },
    { title: 'My orders', href: orders(), icon: Receipt },
];

export function AppSidebar() {
    const { auth } = usePage().props;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={home()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {auth.user.is_admin && (
                    <NavMain label="Admin" items={adminNavItems} />
                )}
                <NavMain label="Shop" items={shopNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
