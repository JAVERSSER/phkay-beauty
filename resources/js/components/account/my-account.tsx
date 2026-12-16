import { Link, router } from '@inertiajs/react';
import {
    Check,
    ChevronLeft,
    Copy,
    Lock,
    LogOut,
    UserRound,
} from 'lucide-react';
import type { ReactNode } from 'react';
import EditProfile from '@/components/account/edit-profile';
import LanguageSwitcher from '@/components/language-switcher';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useClipboard } from '@/hooks/use-clipboard';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import { formatDay, formatMonth } from '@/lib/date';
import type { TranslationKey } from '@/lib/translate';
import { home, logout } from '@/routes';
import { send } from '@/routes/verification';
import type { User } from '@/types';

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <section>
            <h2 className="px-1 text-sm font-semibold text-muted-foreground uppercase">
                {title}
            </h2>
            <p className="px-1 text-sm text-muted-foreground">{description}</p>
            <dl className="mt-3 divide-y rounded-3xl border bg-card shadow-xs">
                {children}
            </dl>
        </section>
    );
}

function Row({
    label,
    value,
    hint,
    locked = false,
    children,
}: {
    label: string;
    value: string | null;
    hint?: string;
    locked?: boolean;
    children?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <div className="px-5 py-4">
            <div className="flex items-center justify-between gap-6">
                <dt className="flex shrink-0 items-center gap-2 text-muted-foreground">
                    {label}
                    {locked && (
                        <Lock
                            className="size-3.5"
                            role="img"
                            aria-label={t('Locked')}
                        />
                    )}
                </dt>
                <dd className="flex min-w-0 items-center gap-2 text-right">
                    {value ? (
                        <span className="min-w-0 wrap-anywhere">{value}</span>
                    ) : (
                        <span className="text-muted-foreground/70">
                            {t('Not set')}
                        </span>
                    )}
                    {children}
                </dd>
            </div>
            {hint && (
                <p className="mt-1 text-sm text-muted-foreground">{hint}</p>
            )}
        </div>
    );
}

function CopyButton({ text }: { text: string }) {
    const { t } = useTranslation();
    const [copied, copy] = useClipboard();
    const Icon = copied === text ? Check : Copy;

    return (
        <button
            type="button"
            onClick={() => void copy(text)}
            aria-label={t('Copy')}
            className="-m-2 cursor-pointer p-2 text-muted-foreground hover:text-foreground"
        >
            <Icon className="size-4" aria-hidden="true" />
        </button>
    );
}

/** What customers see and can change about themselves. */
export default function MyAccount({
    user,
    status,
    genders,
    provinces,
}: {
    user: User;
    status?: string;
    genders: TranslationKey[];
    provinces: TranslationKey[];
}) {
    const { t, locale } = useTranslation();
    const getInitials = useInitials();
    const city = user.city ? t(user.city as TranslationKey) : null;

    return (
        <div className="mx-auto max-w-5xl px-4 pt-8 sm:px-6">
            <div className="flex items-center gap-3">
                <Link
                    href={home()}
                    aria-label={t('Back')}
                    className="-ml-2 p-2 text-muted-foreground hover:text-foreground"
                >
                    <ChevronLeft className="size-5" aria-hidden="true" />
                </Link>
                <h1 className="text-lg font-semibold">{t('My account')}</h1>
            </div>

            <div className="mt-6 grid gap-10 md:grid-cols-[15rem_1fr]">
                <div className="flex flex-col items-center gap-4 self-start text-center">
                    <Avatar className="size-28 border-4 border-background shadow-md ring-1 ring-border">
                        {/* From Telegram or Google. Without one, the initials are shown. */}
                        <AvatarImage
                            src={user.avatar ?? undefined}
                            alt=""
                            referrerPolicy="no-referrer"
                            className="object-cover"
                        />
                        <AvatarFallback
                            className="text-3xl font-medium"
                            aria-hidden="true"
                        >
                            {user.name === user.phone ? (
                                <UserRound className="size-10" />
                            ) : (
                                getInitials(user.name)
                            )}
                        </AvatarFallback>
                    </Avatar>
                    <p className="max-w-full text-xl font-semibold wrap-anywhere">
                        {user.name}
                    </p>
                    <EditProfile
                        user={user}
                        genders={genders}
                        provinces={provinces}
                    />
                </div>

                <div className="space-y-8">
                    <Section
                        title={t('Your details')}
                        description={t('Only you and the shop can see these.')}
                    >
                        <Row label={t('Name')} value={user.name} />
                        <Row
                            label={t('Phone number')}
                            value={user.phone}
                            locked
                        />
                        <Row
                            label={t('Gender')}
                            value={user.gender && t(user.gender)}
                        />
                        <Row
                            label={t('Birthday')}
                            value={
                                user.birthday &&
                                formatDay(user.birthday, locale)
                            }
                        />
                        <Row
                            label={t('Nationality')}
                            value={user.nationality}
                        />
                        <Row
                            label="Telegram"
                            value={
                                user.telegram_username &&
                                `@${user.telegram_username}`
                            }
                            hint={t(
                                'How the shop can contact you about your orders.',
                            )}
                        />
                        <Row
                            label={t('Delivery address')}
                            value={
                                [user.address, city]
                                    .filter(Boolean)
                                    .join(', ') || null
                            }
                            hint={t(
                                'We fill in this address for you at checkout.',
                            )}
                        />
                    </Section>

                    <Section
                        title={t('Account')}
                        description={t('About your account in this shop.')}
                    >
                        <Row label={t('User ID')} value={`${user.id}`} locked>
                            <CopyButton text={`${user.id}`} />
                        </Row>
                        <Row
                            label={t('Email address')}
                            value={user.email}
                            hint={
                                status === 'verification-link-sent'
                                    ? t(
                                          'A new verification link has been sent to your email address.',
                                      )
                                    : undefined
                            }
                        />
                        {user.email !== null &&
                            user.email_verified_at === null && (
                                <div className="px-5 py-4 text-sm text-muted-foreground">
                                    {t('Your email address is unverified.')}{' '}
                                    <Link
                                        href={send()}
                                        as="button"
                                        className="cursor-pointer text-foreground underline underline-offset-4"
                                    >
                                        {t(
                                            'Click here to re-send the verification email.',
                                        )}
                                    </Link>
                                </div>
                            )}
                        <Row
                            label={t('Member since')}
                            value={formatMonth(user.created_at, locale)}
                            locked
                        />
                    </Section>

                    <p className="flex gap-2 px-1 text-sm text-muted-foreground">
                        <Lock
                            className="mt-0.5 size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        {t(
                            'Locked details cannot be changed here. Your phone number comes from Telegram or phone login.',
                        )}
                    </p>

                    <LanguageSwitcher />

                    <Button
                        variant="outline"
                        className="w-full rounded-xl"
                        asChild
                    >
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
                </div>
            </div>
        </div>
    );
}
