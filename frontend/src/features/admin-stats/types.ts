import type { BookingStatus } from '../bookings/types'
import type { DayCount } from '../stats/components/DailyChart'

export const statisticsRanges = [7, 30, 90] as const

export type StatisticsRange = (typeof statisticsRanges)[number]

export type BookingCounts = Record<BookingStatus, number>

export type AdminStatistics = {
  days: StatisticsRange
  users: { tourists: number; providers: number; admins: number; blocked: number }
  providers: { pending: number; approved: number; rejected: number }
  services: { visible: number; hidden: number }
  places: { active: number; inactive: number }
  plans: { tourism: number; medical: number; educational: number }
  bookings: {
    by_status: BookingCounts
    recent: { total: number; by_status: BookingCounts; by_day: DayCount[] }
    attention: { late: number; rejected: number; failed: number; cancel_failed: number }
  }
  complaints: { open: number }
  ratings: { hidden_comments: number }
  group_trips: { open: number; full: number; closed: number; cancelled: number; registered_persons: number }
}
