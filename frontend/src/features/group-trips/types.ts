export type GroupTripStatus = 'open' | 'full' | 'closed' | 'cancelled'

export const groupTripStatusLabels: Record<GroupTripStatus, string> = {
  open: 'التسجيل مفتوح',
  full: 'مكتملة',
  closed: 'التسجيل مغلق',
  cancelled: 'ملغاة',
}

export const groupTripStatusTones: Record<GroupTripStatus, 'neutral' | 'success' | 'warning' | 'danger'> = {
  open: 'success',
  full: 'warning',
  closed: 'neutral',
  cancelled: 'danger',
}

export type GroupTripImage = {
  id: number
  url: string
  /** Credits, only for photos that need them. */
  author: string | null
  license: string | null
  license_url: string | null
  source_url: string | null
  sort_order: number
}

export type GroupTrip = {
  id: number
  title: string
  program: string
  start_date: string
  end_date: string
  /** Price per person in USD. */
  price: string
  capacity: number
  registered_persons: number
  seats_left: number
  status: GroupTripStatus
  has_started: boolean
  cancelled_at: string | null
  cancellation_reason: string | null
  images?: GroupTripImage[]
  provider?: { id: number; business_name: string }
}

export type GroupTripRegistration = {
  id: number
  trip_id: number
  persons: number
  /** The price per person at the time of registering; it does not follow later price changes. */
  price_per_person: string
  total_price: string
  status: 'registered' | 'cancelled'
  registered_at: string | null
  trip?: GroupTrip
}

export type GroupTripFilters = {
  status: '' | 'open' | 'full' | 'closed'
  search: string
  from: string
  to: string
}

export const maxPersonsPerRegistration = 10
