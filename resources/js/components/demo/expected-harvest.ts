/**
 * "2026-12-13T08:30" + 45 days -> "Wed, 27 Jan 2027".
 *
 * The input is a wall-clock time at the farm. Treating it as UTC throughout
 * keeps the visitor's own timezone from shifting the date.
 */
export function expectedHarvest(sownAt: string, cycleDays: number): string | null {
    const date = new Date(`${sownAt}:00Z`);

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    date.setUTCDate(date.getUTCDate() + cycleDays);

    return date.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
}
