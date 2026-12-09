import type { BookingStatus } from '../bookings/types'

export type AttentionKind = 'late' | 'rejected' | 'failed'

export const attentionKindLabels: Record<AttentionKind, string> = {
  late: 'متأخر',
  rejected: 'مرفوض',
  failed: 'تعذّر الإرسال',
}

export const attentionKindTones: Record<AttentionKind, 'warning' | 'danger'> = {
  late: 'warning',
  rejected: 'danger',
  failed: 'danger',
}

export type AttentionBooking = {
  id: number
  kind: AttentionKind
  status: BookingStatus
  age_hours: number
  service: { id: number; name: string }
  provider: { id: number; name: string | null }
  customer: { name: string; email: string }
  start_date: string
  end_date: string
  persons: number
  quoted_price: string
  external_reference: string | null
  attempt_count: number
  last_error: string | null
  created_at: string
}

export type AttentionCounts = Record<AttentionKind, number>

export type AttentionFilters = { kind: AttentionKind | ''; providerId: number | null }
