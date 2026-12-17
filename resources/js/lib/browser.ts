/** Phones and tablets, also when their browser says it is a computer, like on an iPad. */
export function isPhone(): boolean {
    return (
        /iPhone|iPad|iPod|Android/i.test(navigator.userAgent) ||
        (navigator.maxTouchPoints > 1 &&
            window.matchMedia('(pointer: coarse)').matches)
    );
}

export function isAndroid(): boolean {
    return /Android/i.test(navigator.userAgent);
}

/** The browser inside another app, like Telegram or Facebook. Google refuses logins there. */
export function isInAppBrowser(): boolean {
    const agent = navigator.userAgent;

    return (
        // Telegram's own login page looks for this too.
        'TelegramWebviewProxy' in window ||
        'TelegramWebview' in window ||
        /Telegram|FBAN|FBAV|Instagram|Line\/|MicroMessenger|musical_ly|BytedanceWebview|; wv\)/i.test(
            agent,
        ) ||
        // On an iPhone every real browser says Safari.
        (/iPhone|iPad|iPod/i.test(agent) && !/Safari\//i.test(agent))
    );
}

/** A link that opens this address in Chrome, from inside another Android app. */
export function chromeLink(address: string): string {
    const { host, pathname, protocol } = new URL(address);

    return `intent://${host}${pathname}#Intent;scheme=${protocol.slice(0, -1)};package=com.android.chrome;end`;
}
