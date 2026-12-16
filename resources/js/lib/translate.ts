import km from '../../../lang/km.json';

export type Locale = 'en' | 'km';

/** The English text is the key, so a text without a Khmer version is a type error. */
export type TranslationKey = keyof typeof km;

/** Translate a text and fill in placeholders: ":count left" with { count: 3 }. */
export function translate(
    locale: Locale,
    key: TranslationKey,
    values: Record<string, string | number> = {},
): string {
    const text = locale === 'km' ? km[key] : key;

    return text.replace(/:(\w+)/g, (placeholder, name: string) =>
        String(values[name] ?? placeholder),
    );
}
