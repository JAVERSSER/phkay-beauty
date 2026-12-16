import { Head, Link, setLayoutProps } from '@inertiajs/react';
import LoginCodeForm, { CODE_LENGTH } from '@/components/login-code-form';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';
import { redirect } from '@/routes/social-login';
import { verify } from '@/routes/telegram-login';

/** For phones: our Telegram bot sends the code. */
export default function TelegramCode({ url }: { url: string }) {
    setLayoutProps({
        title: 'Continue with Telegram',
        description: `Open Telegram and press Start. You get a ${CODE_LENGTH}-digit code to type here.`,
    });

    return (
        <div className="space-y-6">
            <Head title="Continue with Telegram" />

            <Button className="h-12 w-full" asChild>
                <a href={url}>Open Telegram</a>
            </Button>

            <LoginCodeForm action={verify.form()} />

            <p className="flex justify-center gap-6 text-sm">
                {/* Not an Inertia link: on a computer this leaves the shop. */}
                <a
                    href={redirect.url('telegram')}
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
