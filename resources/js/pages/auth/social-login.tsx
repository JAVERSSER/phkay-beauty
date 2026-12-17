import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { MouseEvent } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import InputError from '@/components/input-error';
import OpenInBrowser from '@/components/open-in-browser';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { isInAppBrowser, isPhone } from '@/lib/browser';
import { home, privacy, terms } from '@/routes';
import { store } from '@/routes/phone-login';
import { redirect } from '@/routes/social-login';

function TelegramIcon() {
    return (
        <svg viewBox="0 0 24 24" className="size-6" aria-hidden="true">
            <circle cx="12" cy="12" r="12" fill="#54a9eb" />
            <path
                fill="#fff"
                d="M5.4 11.9c3.5-1.5 5.8-2.5 7-3 3.3-1.4 4-1.6 4.5-1.6.1 0 .3 0 .5.1.1.1.2.3.2.4v.5c-.2 1.9-1 6.5-1.4 8.6-.2.9-.5 1.2-.8 1.2-.7.1-1.2-.4-1.9-.9-1-.7-1.6-1.1-2.6-1.8-1.2-.8-.4-1.2.3-1.9.2-.2 3.3-3 3.3-3.3 0 0 0-.2-.1-.2-.1-.1-.2 0-.3 0-.1 0-1.8 1.2-5.1 3.4-.5.3-.9.5-1.3.5-.4 0-1.3-.2-1.9-.4-.8-.3-1.4-.4-1.3-.8 0-.3.4-.5.9-.8Z"
            />
        </svg>
    );
}

function GoogleIcon() {
    return (
        <svg viewBox="0 0 48 48" className="size-6" aria-hidden="true">
            <path
                fill="#ea4335"
                d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"
            />
            <path
                fill="#4285f4"
                d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65Z"
            />
            <path
                fill="#fbbc05"
                d="M10.53 28.59A14.5 14.5 0 0 1 9.77 24c0-1.6.28-3.14.76-4.59l-7.98-6.19A23.99 23.99 0 0 0 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19Z"
            />
            <path
                fill="#34a853"
                d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"
            />
        </svg>
    );
}

const providers = [
    { id: 'telegram', label: 'Continue with Telegram', Icon: TelegramIcon },
    { id: 'google', label: 'Continue with Google', Icon: GoogleIcon },
] as const;

/** The same page logs customers in and gives new ones an account. */
export default function SocialLogin() {
    const { name, errors } = usePage().props;
    const [needsBrowser, setNeedsBrowser] = useState(false);

    function leave(
        event: MouseEvent<HTMLAnchorElement>,
        id: (typeof providers)[number]['id'],
    ) {
        if (id === 'google' && isInAppBrowser()) {
            event.preventDefault();
            setNeedsBrowser(true);
        }

        // Some phone browsers tell the server they are a computer.
        if (id === 'telegram' && isPhone()) {
            event.preventDefault();
            window.location.assign(redirect.url(id, { query: { phone: 1 } }));
        }
    }

    return (
        <main className="flex min-h-svh flex-col items-center justify-center gap-8 bg-muted p-6">
            <Head title="Sign in" />

            <div className="w-full max-w-md rounded-3xl border bg-card px-6 py-8 text-card-foreground shadow-xl sm:px-8">
                <Link href={home()} className="mx-auto block w-fit">
                    <AppLogoIcon className="size-12 fill-current" />
                    <span className="sr-only">{name}</span>
                </Link>

                <h1 className="mt-5 text-center text-2xl font-bold">
                    Sign in to {name}
                </h1>

                <Form {...store.form()} className="mt-8 grid gap-3">
                    {({ errors, processing }) => (
                        <>
                            <Label htmlFor="phone">Phone number</Label>
                            <Input
                                id="phone"
                                name="phone"
                                type="tel"
                                autoComplete="tel"
                                placeholder="012 345 678"
                                maxLength={30}
                                required
                                className="h-12 text-base"
                                aria-invalid={errors.phone !== undefined}
                                aria-describedby="phone-error"
                            />
                            <InputError
                                id="phone-error"
                                role="alert"
                                message={errors.phone}
                            />
                            <Button className="h-12" disabled={processing}>
                                {processing && <Spinner />}
                                Send code to Telegram
                            </Button>
                        </>
                    )}
                </Form>

                <div className="my-6 flex items-center gap-4 text-sm text-muted-foreground before:h-px before:flex-1 before:bg-border after:h-px after:flex-1 after:bg-border">
                    or
                </div>

                <div className="grid gap-4">
                    {providers.map(({ id, label, Icon }) => (
                        <Button
                            key={id}
                            variant="outline"
                            className="h-14 justify-start gap-4 px-5 text-base has-[>svg]:px-5"
                            asChild
                        >
                            {/* Not an Inertia link: this leaves the shop. */}
                            <a
                                href={redirect.url(id)}
                                onClick={(event) => leave(event, id)}
                            >
                                <Icon />
                                {label}
                            </a>
                        </Button>
                    ))}
                    {needsBrowser && <OpenInBrowser />}
                </div>

                <InputError
                    role="alert"
                    className="mt-4 text-center"
                    message={errors.login}
                />
            </div>

            <p className="text-center text-sm text-muted-foreground">
                By continuing, you agree to {name}&rsquo;s{' '}
                <Link
                    href={terms()}
                    className="font-semibold text-foreground hover:underline"
                >
                    Terms
                </Link>{' '}
                and{' '}
                <Link
                    href={privacy()}
                    className="font-semibold text-foreground hover:underline"
                >
                    Privacy Policy
                </Link>
            </p>
        </main>
    );
}
