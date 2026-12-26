import type { BookingStatus } from '../bookings/types'
import type { TripType } from '../catalog/types'
import type { PricingUnit } from '../services/types'

export type BookingRecord = {
  id: number
  status: BookingStatus
  service: { id: number; name: string }
  provider: { id: number; name: string | null }
  customer: { name: string; email: string }
  start_date: string
  end_date: string
  persons: number
  quoted_price: string
  created_at: string
}

/** A plan without its title or contents: they stay private to the tourist. */
export type PlanRecord = {
  id: number
  owner: { name: string; email: string }
  trip_type: TripType
  start_date: string
  duration_days: number
  travellers: number
  items_count: number
  bookings_count: number
  created_at: string
}

export type ServiceRecord = {
  id: number
  name: string
  template_name: string
  provider_name: string
  governorate_name: string | null
  price: string
  pricing_unit: PricingUnit
  avg_rating: string | null
  ratings_count: number
  is_visible: boolean
}
