type TelegramWebApp = {
    ready(): void;
    expand(): void;
    isVersionAtLeast(version: string): boolean;
    isFullscreen: boolean;
    requestFullscreen(): void;
};

declare global {
    interface Window {
        Telegram?: { WebApp: TelegramWebApp };
    }
}

/**
 * Telegram puts its details in the address when it opens the shop. Its script
 * keeps them for the session, because a full page load loses the address.
 */
function openedInTelegram(): boolean {
    if (window.location.hash.includes('tgWebAppVersion=')) {
        return true;
    }

    try {
        return (
            sessionStorage
                .getItem('__telegram__initParams')
                ?.includes('tgWebAppVersion') ?? false
        );
    } catch {
        return false; // Storage is blocked.
    }
}

/** Fills the screen when the shop is opened from the Telegram bot. */
export function initializeTelegram(): void {
    if (!openedInTelegram()) {
        return;
    }

    // For the spacing in app.css.
    document.documentElement.dataset.telegram = '';

    const script = document.createElement('script');
    script.src = 'https://telegram.org/js/telegram-web-app.js';
    script.onload = () => {
        const telegram = window.Telegram?.WebApp;

        if (!telegram) {
            return;
        }

        telegram.ready();
        telegram.expand();

        // Older Telegram apps have no full screen, and stay expanded.
        if (telegram.isVersionAtLeast('8.0') && !telegram.isFullscreen) {
            telegram.requestFullscreen();
        }
    };
    document.head.append(script);
}
