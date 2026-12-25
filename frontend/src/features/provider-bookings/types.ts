import type { BookingStatus } from '../bookings/types'
import type { DayCount } from '../stats/components/DailyChart'

export type ProviderBookingSummary = {
  total: number
  by_status: Record<BookingStatus, number>
  /** Confirmed and starting today (UTC date) or later. */
  upcoming_confirmed: number
  last_30_days: number
  by_day: DayCount[]
}
