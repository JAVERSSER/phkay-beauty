import type { Locale } from '@/lib/translate';

const english = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

// Written out because some browsers, Chrome included, have no Khmer dates.
const khmerMonths = [
    'មករា',
    'កុម្ភៈ',
    'មីនា',
    'មេសា',
    'ឧសភា',
    'មិថុនា',
    'កក្កដា',
    'សីហា',
    'កញ្ញា',
    'តុលា',
    'វិច្ឆិកា',
    'ធ្នូ',
];

/** Shows a server date in the visitor's own time zone. */
export function formatDate(value: string, locale: Locale = 'en'): string {
    const date = new Date(value);

    if (locale === 'en') {
        return english.format(date);
    }

    const time = [date.getHours(), date.getMinutes()]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');

    return `${date.getDate()} ${khmerMonths[date.getMonth()]} ${date.getFullYear()}, ${time}`;
}

const englishMonth = new Intl.DateTimeFormat('en-GB', {
    month: 'short',
    year: 'numeric',
});

/** Like "Dec 2026". */
export function formatMonth(value: string, locale: Locale = 'en'): string {
    const date = new Date(value);

    return locale === 'en'
        ? englishMonth.format(date)
        : `${khmerMonths[date.getMonth()]} ${date.getFullYear()}`;
}

const englishDay = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium' });

/** A day without a time, like 2000-12-31, that is the same in every time zone. */
export function formatDay(value: string, locale: Locale = 'en'): string {
    const [year, month, day] = value.split('-').map(Number);

    return locale === 'en'
        ? englishDay.format(new Date(year, month - 1, day))
        : `${day} ${khmerMonths[month - 1]} ${year}`;
}
