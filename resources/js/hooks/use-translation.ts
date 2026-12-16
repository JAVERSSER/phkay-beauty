import { usePage } from '@inertiajs/react';
import { translate } from '@/lib/translate';
import type { TranslationKey } from '@/lib/translate';

export type Translate = (
    key: TranslationKey,
    values?: Record<string, string | number>,
) => string;

export function useTranslation() {
    const { locale } = usePage().props;
    const t: Translate = (key, values) => translate(locale, key, values);

    return { t, locale };
}
