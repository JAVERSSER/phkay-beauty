import { createInertiaApp } from '@inertiajs/react';
import { ButtonTooltip } from '@/components/button-tooltip';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { initializeLanguage } from '@/lib/language';
import { initializeTelegram } from '@/lib/telegram';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';
import ShopLayout from '@/layouts/shop-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name, page) => {
        switch (true) {
            case name.startsWith('shop/'):
                return ShopLayout;
            case [
                'admin/orders/slip',
                'admin/orders/slips',
                'admin/orders/picking',
            ].includes(name):
                return null; // Sheets of paper to print.
            case name === 'auth/social-login':
                return null; // Has its own full page design.
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [
                    page.props.adminArea ? AppLayout : ShopLayout,
                    SettingsLayout,
                ];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <ButtonTooltip />
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#f5b942',
    },
});

// This will set light / dark mode on load...
initializeTheme();

// This keeps <html lang> in step with the chosen language...
initializeLanguage();

// This uses the full height of Telegram when the shop is opened from the bot...
initializeTelegram();
