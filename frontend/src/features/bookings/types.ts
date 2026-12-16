import type { BookingAnswer, BookingField } from '../../shared/forms/bookingFields'

export type BookingStatus = 'sending' | 'pending' | 'confirmed' | 'rejected' | 'cancel_requested' | 'cancelled' | 'failed'

export const bookingStatusLabels: Record<BookingStatus, string> = {
  sending: 'قيد الإرسال',
  pending: 'بانتظار تأكيد المزوّد',
  confirmed: 'مؤكّد',
  rejected: 'مرفوض',
  cancel_requested: 'طلب الإلغاء قيد المعالجة',
  cancelled: 'ملغى',
  failed: 'تعذّر الإرسال',
}

export const bookingStatusTones: Record<BookingStatus, 'neutral' | 'success' | 'warning' | 'danger'> = {
  sending: 'neutral',
  pending: 'warning',
  confirmed: 'success',
  rejected: 'danger',
  cancel_requested: 'warning',
  cancelled: 'neutral',
  failed: 'danger',
}

export const historySourceLabels: Record<'platform' | 'provider_poll' | 'tourist', string> = {
  platform: 'المنصة',
  provider_poll: 'نظام المزوّد',
  tourist: 'السائح',
}

/** Statuses that are still waiting on the provider, so the page refreshes them. */
export const waitingStatuses: BookingStatus[] = ['sending', 'pending', 'cancel_requested']

export type Booking = {
  id: number
  status: BookingStatus
  service: { id: number; name: string; provider_name: string | null; pricing_unit: string }
  plan_item_id: number | null
  /** Set on bookings an office made for one of its group trips. */
  group_trip_id?: number | null
  plan_id?: number | null
  start_date: string
  end_date: string
  persons: number
  /** What the tourist answered to the provider's own booking fields, as saved when booking. */
  answers?: BookingAnswer[]
  quoted_price: string
  external_reference: string | null
  polling_stopped?: boolean
  can_cancel: boolean
  cancel_blocked_reason: string | null
  customer?: { name: string; email: string }
  history?: { from_status: BookingStatus | null; to_status: BookingStatus; source: keyof typeof historySourceLabels; created_at: string }[]
  created_at: string
}

/** What the booking form starts from: a plan item, the plan anchor, or a service page. */
export type BookingDraft = {
  serviceId: number
  serviceName: string
  planItemId: number | null
  /** The plan whose chosen entity is booked (a plan item is not involved). */
  planId?: number | null
  /** A service page booking: the platform creates a plan holding only this booking. */
  createPlan?: boolean
  startDate: string
  endDate: string
  persons: number
  /** The extra fields the provider asks for when booking this service. */
  fields?: BookingField[]
}
