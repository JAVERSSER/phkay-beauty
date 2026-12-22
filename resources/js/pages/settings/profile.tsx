import { Form, Head, Link, usePage } from '@inertiajs/react';
import MyAccount from '@/components/account/my-account';
import ProfilePhoto from '@/components/account/profile-photo';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import LanguageSwitcher from '@/components/language-switcher';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/translate';
// The page below MyAccount is the admin's, under /admin.
import { edit, update } from '@/routes/admin/profile';
import { send } from '@/routes/admin/verification';
import type { Auth } from '@/types';

type PageProps = {
    adminArea: boolean;
    auth: Auth;
};

export default function Profile({
    status,
    hasPhoto,
    genders,
    provinces,
}: {
    status?: string;
    hasPhoto: boolean;
    genders: TranslationKey[];
    provinces: TranslationKey[];
}) {
    const { t } = useTranslation();
    const { adminArea, auth } = usePage<PageProps>().props;
    const { user } = auth;

    // The admin and the shop have separate logins: in the shop, an admin account
    // is a customer too.
    if (!adminArea) {
        return (
            <>
                <Head title={t('My account')} />
                <MyAccount
                    user={user}
                    status={status}
                    hasPhoto={hasPhoto}
                    genders={genders}
                    provinces={provinces}
                />
            </>
        );
    }

    return (
        <>
            <Head title={t('Profile settings')} />

            <h1 className="sr-only">{t('Profile settings')}</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title={t('Personal details')}
                    description={t('Update your name and email address')}
                />

                <div className="flex flex-col items-start">
                    <ProfilePhoto user={user} hasPhoto={hasPhoto} />
                </div>

                <Form
                    {...update.form()}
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
                                    defaultValue={user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder={t('Full name')}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    {t('Email address')}
                                </Label>
                                <Input
                                    id="email"
                                    type="email"
                                    defaultValue={user.email ?? ''}
                                    name="email"
                                    required
                                    autoComplete="email"
                                    placeholder={t('Email address')}
                                />
                                <InputError message={errors.email} />
                            </div>

                            {user.email_verified_at === null && (
                                <div className="text-sm text-muted-foreground">
                                    {t('Your email address is unverified.')}{' '}
                                    <Link
                                        href={send()}
                                        as="button"
                                        className="text-foreground underline underline-offset-4"
                                    >
                                        {t(
                                            'Click here to re-send the verification email.',
                                        )}
                                    </Link>
                                    {status === 'verification-link-sent' && (
                                        <p className="mt-2 font-medium text-green-600">
                                            {t(
                                                'A new verification link has been sent to your email address.',
                                            )}
                                        </p>
                                    )}
                                </div>
                            )}

                            <Button
                                disabled={processing}
                                data-test="update-profile-button"
                            >
                                {t('Save')}
                            </Button>
                        </>
                    )}
                </Form>
            </div>

            <LanguageSwitcher />

            {/* Deleting asks for a password, which only admins have. */}
            <DeleteUser />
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
