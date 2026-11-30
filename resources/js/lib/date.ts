// Dates arrive as ISO strings; format for display using the app's current locale
// (not the browser's), so Arabic sessions don't show US-formatted dates.

const intlLocale = (locale: string) => (locale === 'ar' ? 'ar' : 'en-GB');

/** A moment in time, in the viewer's time zone: "30/11/2026, 11:40" */
export const formatDateTime = (iso: string, locale: string) =>
    new Date(iso).toLocaleString(intlLocale(locale), {
        dateStyle: 'short',
        timeStyle: 'short',
    });

/** The day of a moment in time, in the viewer's time zone: "30/11/2026" */
export const formatDate = (iso: string, locale: string) =>
    new Date(iso).toLocaleDateString(intlLocale(locale), { dateStyle: 'short' });

/** A date with no time (invoice date): pinned to UTC so it never shifts a day. */
export const formatCalendarDate = (iso: string, locale: string) =>
    new Date(iso).toLocaleDateString(intlLocale(locale), { dateStyle: 'short', timeZone: 'UTC' });
