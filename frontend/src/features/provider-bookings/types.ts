import type { BookingStatus } from '../bookings/types'

export type ProviderBookingSummary = {
  total: number
  by_status: Record<BookingStatus, number>
  /** Confirmed and starting today (UTC date) or later. */
  upcoming_confirmed: number
  last_30_days: number
}
