import { router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { useAccountRoutes } from '@/hooks/use-account-routes';
import { useTranslation } from '@/hooks/use-translation';
import type { Locale } from '@/lib/translate';
import { cn } from '@/lib/utils';

// Each language is written in its own script, so everyone can find theirs.
const languages: { value: Locale; label: string }[] = [
    { value: 'en', label: 'English' },
    { value: 'km', label: 'ភាសាខ្មែរ' },
];

export default function LanguageSwitcher() {
    const { t, locale } = useTranslation();
    const [busy, setBusy] = useState(false);
    const { language } = useAccountRoutes();

    const choose = (value: Locale) =>
        router.put(
            language.update(),
            { locale: value },
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                // Forget pages that were preloaded in the old language.
                onSuccess: () => router.flushAll(),
                onFinish: () => setBusy(false),
            },
        );

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title={t('Language')}
                description={t(
                    'Choose the language you want to use in the shop',
                )}
            />
            <div
                role="group"
                aria-label={t('Language')}
                className="grid grid-cols-2 gap-3"
            >
                {languages.map(({ value, label }) => (
                    <button
                        key={value}
                        type="button"
                        lang={value}
                        aria-pressed={value === locale}
                        disabled={busy || value === locale}
                        onClick={() => choose(value)}
                        className={cn(
                            'rounded-lg border px-4 py-3 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring',
                            value === locale
                                ? 'border-primary ring-1 ring-primary'
                                : 'hover:bg-accent disabled:opacity-60',
                        )}
                    >
                        {label}
                    </button>
                ))}
            </div>
        </div>
    );
}
