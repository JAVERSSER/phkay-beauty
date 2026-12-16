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
