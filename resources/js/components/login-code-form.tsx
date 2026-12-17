import type { FormComponentRef } from '@inertiajs/core';
import { Form } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { ClipboardPaste } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';

export const CODE_LENGTH = 6;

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

/** The boxes for a login code. They sign in by themselves once filled in. */
export default function LoginCodeForm({
    action,
    autoFocus = false,
}: {
    action: { action: string; method: 'post' };
    autoFocus?: boolean;
}) {
    const [code, setCode] = useState('');
    const [pasteError, setPasteError] = useState('');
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

    /** The browser may ask first: an iPhone shows its own small Paste button. */
    async function pasteCode() {
        setPasteError('');

        try {
            const text = await navigator.clipboard.readText();
            // Also finds the code when the whole message was copied.
            const copied = text.match(/(?:^|\D)(\d{6})(?!\d)/)?.[1];

            if (copied) {
                setCode(copied);
            } else {
                setPasteError(
                    'No code found. Copy the code in Telegram first.',
                );
            }
        } catch {
            // Not allowed by the customer, or not possible inside some apps.
            setPasteError('We could not paste the code. Please type it here.');
        }
    }

    function signIn(complete: string) {
        lastTried.current = complete;
        form.current?.submit();
    }

    return (
        <Form
            {...action}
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
                            onChange={(value) => {
                                setCode(value);
                                setPasteError('');
                            }}
                            onComplete={signIn}
                            pasteTransformer={(text) => text.replace(/\D/g, '')}
                            aria-label="Login code"
                            maxLength={CODE_LENGTH}
                            pattern={REGEXP_ONLY_DIGITS}
                            autoComplete="one-time-code"
                            required
                            autoFocus={autoFocus}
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
                        <InputError
                            role="alert"
                            message={pasteError || errors.code}
                        />
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        className="h-12 w-full"
                        disabled={processing}
                        onClick={pasteCode}
                    >
                        <ClipboardPaste />
                        Paste code
                    </Button>

                    <Button className="w-full" disabled={processing}>
                        {processing && <Spinner />}
                        Sign in
                    </Button>
                </>
            )}
        </Form>
    );
}
