import { Form } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/translate';
import type { User } from '@/types';

function Field({
    name,
    label,
    error,
    children,
}: {
    name: string;
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function Select({
    options,
    empty,
    ...props
}: ComponentProps<'select'> & { options: TranslationKey[]; empty: string }) {
    const { t } = useTranslation();

    return (
        <select
            className="h-9 w-full rounded-md border border-input bg-background px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
            {...props}
        >
            <option value="">{empty}</option>
            {options.map((option) => (
                <option key={option} value={option}>
                    {t(option)}
                </option>
            ))}
        </select>
    );
}

export default function EditProfile({
    user,
    genders,
    provinces,
}: {
    user: User;
    genders: TranslationKey[];
    provinces: TranslationKey[];
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="outline" className="rounded-xl">
                    <Pencil aria-hidden="true" />
                    {t('Edit profile')}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90svh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{t('Edit profile')}</DialogTitle>
                    <DialogDescription>
                        {t('Only your name is required.')}
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...ProfileController.update.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field
                                name="name"
                                label={t('Name')}
                                error={errors.name}
                            >
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user.name}
                                    required
                                    maxLength={255}
                                    autoComplete="name"
                                />
                            </Field>
                            <Field
                                name="gender"
                                label={t('Gender')}
                                error={errors.gender}
                            >
                                <Select
                                    id="gender"
                                    name="gender"
                                    defaultValue={user.gender ?? ''}
                                    options={genders}
                                    empty={t('Not set')}
                                />
                            </Field>
                            <Field
                                name="birthday"
                                label={t('Birthday')}
                                error={errors.birthday}
                            >
                                <Input
                                    id="birthday"
                                    name="birthday"
                                    type="date"
                                    defaultValue={user.birthday ?? ''}
                                    autoComplete="bday"
                                />
                            </Field>
                            <Field
                                name="nationality"
                                label={t('Nationality')}
                                error={errors.nationality}
                            >
                                <Input
                                    id="nationality"
                                    name="nationality"
                                    defaultValue={user.nationality ?? ''}
                                    maxLength={60}
                                />
                            </Field>
                            <Field
                                name="telegram_username"
                                label="Telegram"
                                error={errors.telegram_username}
                            >
                                <Input
                                    id="telegram_username"
                                    name="telegram_username"
                                    defaultValue={user.telegram_username ?? ''}
                                    placeholder="@username"
                                    autoCapitalize="none"
                                    autoComplete="off"
                                />
                            </Field>
                            <Field
                                name="email"
                                label={t('Email address')}
                                error={errors.email}
                            >
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={user.email ?? ''}
                                    autoComplete="email"
                                />
                            </Field>
                            <Field
                                name="address"
                                label={t('House and street')}
                                error={errors.address}
                            >
                                <Input
                                    id="address"
                                    name="address"
                                    defaultValue={user.address ?? ''}
                                    maxLength={255}
                                    autoComplete="street-address"
                                />
                            </Field>
                            <Field
                                name="city"
                                label={t('City or province')}
                                error={errors.city}
                            >
                                <Select
                                    id="city"
                                    name="city"
                                    defaultValue={user.city ?? ''}
                                    options={provinces}
                                    empty={t('Not set')}
                                />
                            </Field>
                            <div className="flex justify-end gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setOpen(false)}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button disabled={processing}>
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
