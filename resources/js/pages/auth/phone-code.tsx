import type { FormComponentRef } from '@inertiajs/core';
import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store, verify } from '@/routes/phone-login';

const CODE_LENGTH = 6;

/** May we read the clipboard without the browser asking the customer? */
async function mayReadClipboard(): Promise<boolean> {
    try {
        const permission = await navigator.permissions.query({
            name: 'clipboard-read' as PermissionName,
        });

        return permission.state === 'granted';
    } catch {
        // Safari and Firefox do not know this permission.
        return false;
    }
}

export default function PhoneCode({ phone }: { phone: string }) {
    const [code, setCode] = useState('');
    const [pasteFailed, setPasteFailed] = useState(false);
    const form = useRef<FormComponentRef>(null);
    const lastTried = useRef('');

    // Coming back from Telegram with a copied code signs in, once the browser allows it.
    useEffect(() => {
        async function readCopiedCode() {
            if (!(await mayReadClipboard())) {
                return;
            }

            const text = await navigator.clipboard.readText().catch(() => '');
            const copied = text.trim();

            // Only a code and nothing else, and never the same wrong one twice.
            if (/^\d{6}$/.test(copied) && copied !== lastTried.current) {
                setCode(copied);
            }
        }

        window.addEventListener('focus', readCopiedCode);

        return () => window.removeEventListener('focus', readCopiedCode);
    }, []);

    async function pasteCode() {
        // The first time, the browser asks the customer if this is allowed.
        const text = await navigator.clipboard?.readText().catch(() => '');
        const copied = text?.match(/(?:^|\D)(\d{6})(?!\d)/)?.[1];

        setPasteFailed(copied === undefined);

        if (copied !== undefined) {
            setCode(copied);
        }
    }

    function signIn(complete: string) {
        lastTried.current = complete;
        form.current?.submit();
    }

    setLayoutProps({
        title: 'Enter your code',
        description: `We sent a ${CODE_LENGTH}-digit code to the Telegram account of ${phone}`,
    });

    return (
        <div className="space-y-6">
            <Head title="Enter your code" />

            <Form
                {...verify.form()}
                ref={form}
                // The boxes keep their own value, so resetting the form is not enough.
                onError={() => setCode('')}
                className="space-y-4"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex flex-col items-center gap-3 text-center">
                            <InputOTP
                                name="code"
                                value={code}
                                onChange={setCode}
                                onComplete={signIn}
                                pasteTransformer={(text) =>
                                    text.replace(/\D/g, '')
                                }
                                aria-label="Login code"
                                maxLength={CODE_LENGTH}
                                pattern={REGEXP_ONLY_DIGITS}
                                autoComplete="one-time-code"
                                required
                                autoFocus
                            >
                                <InputOTPGroup>
                                    {Array.from(
                                        { length: CODE_LENGTH },
                                        (_, index) => (
                                            <InputOTPSlot
                                                key={index}
                                                index={index}
                                                className="size-11 text-lg"
                                            />
                                        ),
                                    )}
                                </InputOTPGroup>
                            </InputOTP>
                            <InputError role="alert" message={errors.code} />
                            <Button
                                type="button"
                                variant="outline"
                                disabled={processing}
                                onClick={pasteCode}
                            >
                                Paste code
                            </Button>
                            {pasteFailed && (
                                <p
                                    role="status"
                                    className="text-sm text-muted-foreground"
                                >
                                    No code found. Copy it in Telegram, or type
                                    it here.
                                </p>
                            )}
                        </div>

                        <Button className="w-full" disabled={processing}>
                            {processing && <Spinner />}
                            Sign in
                        </Button>
                    </>
                )}
            </Form>

            <Form {...store.form()} className="text-center">
                {({ errors, processing, recentlySuccessful }) => (
                    <>
                        <input type="hidden" name="phone" value={phone} />
                        <Button variant="link" disabled={processing}>
                            Send a new code
                        </Button>
                        <InputError role="alert" message={errors.phone} />
                        {recentlySuccessful && (
                            <p
                                role="status"
                                className="text-sm text-muted-foreground"
                            >
                                We sent a new code.
                            </p>
                        )}
                    </>
                )}
            </Form>

            <p className="text-center text-sm">
                <Link href={login()} className="underline underline-offset-4">
                    Use another number
                </Link>
            </p>
        </div>
    );
}
