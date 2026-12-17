import { Head, Link, setLayoutProps } from '@inertiajs/react';
import LoginCodeForm, { CODE_LENGTH } from '@/components/login-code-form';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { login } from '@/routes';
import { redirect } from '@/routes/social-login';
import { verify } from '@/routes/telegram-login';

/** For phones: our Telegram bot sends the code. */
export default function TelegramCode({ url }: { url: string }) {
    const [copied, copy] = useClipboard();
    const bot = new URL(url);
    const message = `/start ${bot.searchParams.get('start')}`;

    setLayoutProps({
        title: 'Continue with Telegram',
        description: `Open Telegram and press Start. Copy the ${CODE_LENGTH}-digit code you get, then come back and press Paste code.`,
    });

    return (
        <div className="space-y-6">
            <Head title="Continue with Telegram" />

            <Button className="h-12 w-full" asChild>
                <a href={url}>Open Telegram</a>
            </Button>

            <details className="text-sm text-muted-foreground">
                <summary className="cursor-pointer text-center underline underline-offset-4">
                    Telegram does not open?
                </summary>
                <div className="mt-3 grid gap-3">
                    <p>
                        Open the Telegram app yourself, search for{' '}
                        <strong>@{bot.pathname.slice(1)}</strong> and send it
                        this message:
                    </p>
                    <code className="rounded-lg bg-muted p-3 break-all select-all">
                        {message}
                    </code>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => copy(message)}
                    >
                        {copied ? 'Copied' : 'Copy message'}
                    </Button>
                </div>
            </details>

            <LoginCodeForm action={verify.form()} />

            <p className="flex justify-center gap-6 text-sm">
                {/* Not an Inertia link: without the bot this leaves the shop. */}
                <a
                    href={redirect.url('telegram', { query: { phone: 1 } })}
                    className="underline underline-offset-4"
                >
                    Start again
                </a>
                <Link href={login()} className="underline underline-offset-4">
                    Other ways to sign in
                </Link>
            </p>
        </div>
    );
}
