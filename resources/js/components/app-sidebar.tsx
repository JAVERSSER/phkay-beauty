import { Link, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    LayoutDashboard,
    Package,
    Star,
    Tags,
    Users,
    Wallet,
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
import { home } from '@/routes/admin';
import { index as adminCategories } from '@/routes/admin/categories';
import { index as adminExpenses } from '@/routes/admin/expenses';
import { index as adminOrders } from '@/routes/admin/orders';
import { index as adminProducts } from '@/routes/admin/products';
import { index as adminReviews } from '@/routes/admin/reviews';
import { index as adminUsers } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const adminNavItems: NavItem[] = [
    { title: 'Dashboard', href: home(), icon: LayoutDashboard },
    { title: 'Orders', href: adminOrders(), icon: ClipboardList },
    { title: 'Expenses', href: adminExpenses(), icon: Wallet },
    { title: 'Products', href: adminProducts(), icon: Package },
    { title: 'Categories', href: adminCategories(), icon: Tags },
    { title: 'Reviews', href: adminReviews(), icon: Star },
    { title: 'Users', href: adminUsers(), icon: Users },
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
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
