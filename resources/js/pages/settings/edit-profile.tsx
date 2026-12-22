import { Form, Head, Link, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronLeft, ChevronsUpDown } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import ProfilePhoto from '@/components/account/profile-photo';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { useTranslation } from '@/hooks/use-translation';
import { countryNames } from '@/lib/countries';
import type { TranslationKey } from '@/lib/translate';
import { cn } from '@/lib/utils';
import { edit, update } from '@/routes/profile';
import type { Auth } from '@/types';

const field =
    'h-12 w-full rounded-xl border border-input bg-background px-4 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-destructive';

function Field({
    id,
    label,
    hint,
    error,
    children,
}: {
    id: string;
    label: string;
    hint?: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <label htmlFor={id} className="font-medium">
                {label}
            </label>
            {children}
            {hint && <p className="text-sm text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

function Select({
    placeholder,
    options,
    icon: Icon = ChevronDown,
    className,
    ...props
}: ComponentProps<'select'> & {
    placeholder: string;
    options: { value: string; label: string }[];
    icon?: typeof ChevronDown;
}) {
    const [value, setValue] = useState(String(props.defaultValue ?? ''));

    return (
        <div className={cn('relative', className)}>
            <select
                {...props}
                onChange={(event) => {
                    setValue(event.target.value);
                    props.onChange?.(event);
                }}
                className={cn(
                    field,
                    'cursor-pointer appearance-none pr-10',
                    value === '' && 'text-muted-foreground',
                )}
            >
                <option value="">{placeholder}</option>
                {options.map((option) => (
                    <option
                        key={option.value}
                        value={option.value}
                        className="text-foreground"
                    >
                        {option.label}
                    </option>
                ))}
            </select>
            <Icon
                className="pointer-events-none absolute top-1/2 right-4 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
        </div>
    );
}

function Birthday({ value }: { value: string | null }) {
    const { t, locale } = useTranslation();
    const [year0, month0, day0] = value?.split('-') ?? [];
    const [year, setYear] = useState(year0 ?? '');
    const [month, setMonth] = useState(month0 ?? '');
    const [day, setDay] = useState(day0 ?? '');
    const locked = value !== null;

    const thisYear = new Date().getFullYear();
    // February has 29 days unless the year is known and not a leap year.
    const days = new Date(
        Number(year || 2000),
        Number(month || 1),
        0,
    ).getDate();
    const months = useMemo(() => {
        const format = new Intl.DateTimeFormat(locale, { month: 'long' });

        return Array.from({ length: 12 }, (_, i) => ({
            value: String(i + 1).padStart(2, '0'),
            label: format.format(new Date(2000, i, 1)),
        }));
    }, [locale]);

    // Choosing one part asks for the others, so no half date is lost.
    const started = !locked && (year || month || day) !== '';
    const birthday = year && month && day ? `${year}-${month}-${day}` : '';

    return (
        <>
            <div className="grid grid-cols-[1fr_1.4fr_1fr] gap-3">
                <Select
                    id="birthday"
                    aria-label={t('Day')}
                    placeholder={t('Day')}
                    defaultValue={day}
                    disabled={locked}
                    required={started}
                    onChange={(event) => setDay(event.target.value)}
                    options={Array.from({ length: days }, (_, i) => ({
                        value: String(i + 1).padStart(2, '0'),
                        label: String(i + 1),
                    }))}
                />
                <Select
                    aria-label={t('Month')}
                    placeholder={t('Month')}
                    defaultValue={month}
                    disabled={locked}
                    required={started}
                    onChange={(event) => setMonth(event.target.value)}
                    options={months}
                />
                <Select
                    aria-label={t('Year')}
                    placeholder={t('Year')}
                    defaultValue={year}
                    disabled={locked}
                    required={started}
                    onChange={(event) => setYear(event.target.value)}
                    options={Array.from(
                        { length: thisYear - 1900 },
                        (_, i) => ({
                            value: String(thisYear - i),
                            label: String(thisYear - i),
                        }),
                    )}
                />
            </div>
            {!locked && (
                <input type="hidden" name="birthday" value={birthday} />
            )}
        </>
    );
}

/** The customer's own page to change what the shop knows about them. */
export default function EditProfile({
    hasPhoto,
    genders,
}: {
    hasPhoto: boolean;
    genders: TranslationKey[];
}) {
    const { t, locale } = useTranslation();
    const { user } = usePage<{ auth: Auth }>().props.auth;

    const countries = useMemo(() => {
        const names = countryNames(locale);

        // Keep a nationality saved before there was a list.
        if (
            user.nationality &&
            !names.some((c) => c.value === user.nationality)
        ) {
            names.unshift({ value: user.nationality, label: user.nationality });
        }

        return names;
    }, [locale, user.nationality]);

    return (
        <div className="mx-auto max-w-5xl px-4 pt-8 pb-12 sm:px-6">
            <Head title={t('Edit profile')} />

            <div className="flex items-center gap-3">
                <Link
                    href={edit()}
                    aria-label={t('Back')}
                    className="-ml-2 p-2 text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft className="size-5" aria-hidden="true" />
                </Link>
                <h1 className="text-lg font-semibold">{t('Edit profile')}</h1>
            </div>

            <div className="mt-6 grid gap-10 md:grid-cols-[15rem_1fr]">
                <div className="self-start">
                    <ProfilePhoto user={user} hasPhoto={hasPhoto} compact />
                </div>

                <Form {...update.form()} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 rounded-3xl border bg-card p-6 shadow-xs">
                                <Field
                                    id="name"
                                    label={t('Name')}
                                    error={errors.name}
                                >
                                    <input
                                        id="name"
                                        name="name"
                                        defaultValue={user.name}
                                        required
                                        maxLength={255}
                                        autoComplete="name"
                                        className={field}
                                    />
                                </Field>

                                {/* It comes from Telegram or phone login. */}
                                <Field
                                    id="phone"
                                    label={t('Phone number')}
                                    hint={t(
                                        'Used to suggest your number at checkout.',
                                    )}
                                >
                                    <input
                                        id="phone"
                                        value={user.phone ?? ''}
                                        placeholder="012 345 678"
                                        readOnly
                                        disabled
                                        className={field}
                                    />
                                </Field>

                                <Field
                                    id="gender"
                                    label={t('Gender')}
                                    error={errors.gender}
                                >
                                    <Select
                                        id="gender"
                                        name="gender"
                                        defaultValue={user.gender ?? ''}
                                        placeholder={t('Select')}
                                        options={genders.map((gender) => ({
                                            value: gender,
                                            label: t(gender),
                                        }))}
                                    />
                                </Field>

                                <Field
                                    id="birthday"
                                    label={t('Birthday')}
                                    hint={
                                        user.birthday
                                            ? t(
                                                  'Your birthday is set and cannot be changed.',
                                              )
                                            : t(
                                                  'You can only set this once — it unlocks birthday offers, so it cannot be changed afterwards.',
                                              )
                                    }
                                    error={errors.birthday}
                                >
                                    <Birthday value={user.birthday} />
                                </Field>

                                <Field
                                    id="nationality"
                                    label={t('Nationality')}
                                    error={errors.nationality}
                                >
                                    <Select
                                        id="nationality"
                                        name="nationality"
                                        defaultValue={user.nationality ?? ''}
                                        placeholder={t('Select your country')}
                                        icon={ChevronsUpDown}
                                        options={countries}
                                    />
                                </Field>

                                <Field
                                    id="telegram_username"
                                    label="Telegram"
                                    hint={t(
                                        'How the shop will contact you about your orders.',
                                    )}
                                    error={errors.telegram_username}
                                >
                                    <div className="relative">
                                        <span
                                            className="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-muted-foreground"
                                            aria-hidden="true"
                                        >
                                            @
                                        </span>
                                        <input
                                            id="telegram_username"
                                            name="telegram_username"
                                            defaultValue={
                                                user.telegram_username ?? ''
                                            }
                                            placeholder="username"
                                            autoCapitalize="none"
                                            autoComplete="off"
                                            spellCheck={false}
                                            className={cn(field, 'pl-9')}
                                        />
                                    </div>
                                </Field>
                            </div>

                            <div className="flex justify-end gap-3">
                                <Button
                                    variant="outline"
                                    size="lg"
                                    className="h-12 rounded-xl px-10"
                                    asChild
                                >
                                    <Link href={edit()}>{t('Cancel')}</Link>
                                </Button>
                                <Button
                                    size="lg"
                                    className="h-12 rounded-xl px-12"
                                    disabled={processing}
                                >
                                    {t('Save')}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </div>
    );
}
