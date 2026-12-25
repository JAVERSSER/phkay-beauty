<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Telegram opens the shop at half height. Ask for the full height now, without waiting for the rest of the page. --}}
        <script>
            (function() {
                if (!window.location.hash.includes('tgWebAppVersion=')) {
                    return;
                }

                try {
                    if (window.TelegramWebviewProxy) {
                        window.TelegramWebviewProxy.postEvent('web_app_expand', '{}');
                    } else if (window.external && 'notify' in window.external) {
                        window.external.notify(JSON.stringify({ eventType: 'web_app_expand', eventData: {} }));
                    }
                } catch (error) {
                    // telegram.ts asks again.
                }
            })();
        </script>

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                if (prefersDark) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: oklch(1 0 0);
            }

            html.dark {
                background-color: #12142b;
            }
        </style>

        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
