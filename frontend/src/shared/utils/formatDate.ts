const formatter = new Intl.DateTimeFormat('ar-SY', { dateStyle: 'medium', timeStyle: 'short' })

export function formatDateTime(value: string): string {
  return formatter.format(new Date(value))
}

const dayMonthFormatter = new Intl.DateTimeFormat('ar-SY-u-nu-latn', { day: 'numeric', month: 'long', timeZone: 'UTC' })

/** A date without a time (YYYY-MM-DD) as a day and month. */
export function formatDayMonth(value: string): string {
  return dayMonthFormatter.format(new Date(value))
}

const dateFormatter = new Intl.DateTimeFormat('ar-SY', { weekday: 'long', day: 'numeric', month: 'long', timeZone: 'UTC' })

/** A calendar date such as "2027-01-02" (no time zone shift). */
export function formatDate(value: string): string {
  return dateFormatter.format(new Date(`${value}T00:00:00Z`))
}
