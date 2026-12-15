const dateTime = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/** Shows a server date in the visitor's own time zone. */
export function formatDate(value: string): string {
    return dateTime.format(new Date(value));
}
