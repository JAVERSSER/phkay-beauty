import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useState } from 'react';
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

export default function PhoneCode({ phone }: { phone: string }) {
    const [code, setCode] = useState('');

    setLayoutProps({
        title: 'Enter your code',
        description: `We sent a ${CODE_LENGTH}-digit code to the Telegram account of ${phone}`,
    });

    return (
        <div className="space-y-6">
            <Head title="Enter your code" />

            <Form
                {...verify.form()}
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
