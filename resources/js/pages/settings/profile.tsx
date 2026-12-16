import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import LanguageSwitcher from '@/components/language-switcher';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TranslationKey } from '@/lib/translate';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';
import { useTranslation } from '@/hooks/use-translation';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
    provinces,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    provinces: TranslationKey[];
}) {
    const { t } = useTranslation();
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title={t('Profile settings')} />

            <h1 className="sr-only">{t('Profile settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Personal details')}
                    description={
                        auth.user.is_admin
                            ? t('Update your name and email address')
                            : t('Update your name and delivery address')
                    }
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">{t('Name')}</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder={t('Full name')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email ?? ''}
                                    name="email"
                                    // Telegram customers may have none.
                                    required={auth.user.is_admin}
                                    autoComplete="email"
                                    placeholder={t('Email address')}
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email !== null &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            {t(
                                                'Your email address is unverified.',
                                            )}{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                            >
                                                {t(
                                                    'Click here to re-send the verification email.',
                                                )}
                                            </Link>
                                        </p>

                                        {status ===
                                            'verification-link-sent' && (
                                            <div className="mt-2 text-sm font-medium text-green-600">
                                                {t(
                                                    'A new verification link has been sent to your email address.',
                                                )}
                                            </div>
                                        )}
                                    </div>
                                )}

                            {!auth.user.is_admin && (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="address">
                                            {t('House and street')}
                                        </Label>

                                        <Input
                                            id="address"
                                            className="mt-1 block w-full"
                                            defaultValue={
                                                auth.user.address ?? ''
                                            }
                                            name="address"
                                            maxLength={255}
                                            autoComplete="street-address"
                                            placeholder={t('House and street')}
                                        />

                                        <InputError
                                            className="mt-2"
                                            message={errors.address}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="city">
                                            {t('City or province')}
                                        </Label>

                                        <select
                                            id="city"
                                            name="city"
                                            defaultValue={auth.user.city ?? ''}
                                            className="mt-1 h-9 w-full rounded-md border border-input bg-background px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                                        >
                                            <option value="">
                                                {t('City or province')}
                                            </option>
                                            {provinces.map((province) => (
                                                <option
                                                    key={province}
                                                    value={province}
                                                >
                                                    {t(province)}
                                                </option>
                                            ))}
                                        </select>

                                        <InputError
                                            className="mt-2"
                                            message={errors.city}
                                        />

                                        <p className="text-sm text-muted-foreground">
                                            {t(
                                                'We fill in this address for you at checkout.',
                                            )}
                                        </p>
                                    </div>
                                </>
                            )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <LanguageSwitcher />

            {/* Admins log out from the menu in the admin area. */}
            {!auth.user.is_admin && (
                <Button variant="outline" className="w-full" asChild>
                    <Link
                        href={logout()}
                        as="button"
                        // Forget preloaded pages, so nobody else sees them.
                        onClick={() => router.flushAll()}
                        data-test="logout-button"
                    >
                        <LogOut aria-hidden="true" />
                        {t('Log out')}
                    </Link>
                </Button>
            )}

            {/* Deleting asks for a password, which only admins have. */}
            {auth.user.is_admin && <DeleteUser />}
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
