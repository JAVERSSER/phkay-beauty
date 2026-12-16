import { Form, Head, Link, setLayoutProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import LoginCodeForm, { CODE_LENGTH } from '@/components/login-code-form';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';
import { store, verify } from '@/routes/phone-login';

export default function PhoneCode({ phone }: { phone: string }) {
    setLayoutProps({
        title: 'Enter your code',
        description: `We sent a ${CODE_LENGTH}-digit code to the Telegram account of ${phone}`,
    });

    return (
        <div className="space-y-6">
            <Head title="Enter your code" />

            <LoginCodeForm action={verify.form()} autoFocus />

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
