// Minimal types for the parts of Telegram's Web App script that we use.
// Full reference: https://core.telegram.org/bots/webapps

interface TelegramUser {
  id: number;
  first_name: string;
  last_name?: string;
  username?: string;
  language_code?: string;
  photo_url?: string;
}

interface TelegramWebApp {
  initData: string;
  initDataUnsafe: { user?: TelegramUser };
  version: string;
  ready(): void;
  expand(): void;
  isVersionAtLeast(version: string): boolean;
  isFullscreen: boolean;
  requestFullscreen(): void;
}

interface Window {
  Telegram?: { WebApp: TelegramWebApp };
}
