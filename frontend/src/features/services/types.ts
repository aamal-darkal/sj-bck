import type { ActivityLevel, TreatmentPhase } from '../../shared/activity/activity'
import type { BookingField } from '../../shared/forms/bookingFields'
import type { ContactType } from '../provider-profile/types'

export type PricingUnit = 'per_night' | 'per_person' | 'per_session' | 'per_day' | 'fixed'

export const pricingUnitLabels: Record<PricingUnit, string> = {
  per_night: 'لليلة',
  per_person: 'للشخص',
  per_session: 'للجلسة',
  per_day: 'لليوم',
  fixed: 'سعر ثابت',
}

export type ProviderContact = {
  type: ContactType
  value: string
}

export type PublicProvider = {
  id: number
  business_name: string
  main_image_url: string | null
  contacts: ProviderContact[]
  working_hours: { day_of_week: number; opens_at: string; closes_at: string }[]
  images: { id: number; url: string }[]
}

/** A template field the provider filled in. */
export type ServiceField = {
  label: string
  type: 'text' | 'number' | 'boolean' | 'date' | 'time' | 'select' | 'url'
  value: string | number | boolean
}

/** A publicly visible service as tourists see it. */
export type ServiceDetail = {
  id: number
  name: string
  template_name?: string
  provider_name?: string
  governorate_name?: string | null
  price: string
  pricing_unit: PricingUnit
  estimated_duration_minutes: number | null
  activity_level?: ActivityLevel | null
  avg_rating: string | null
  ratings_count: number
  bookable?: boolean
  /** The extra fields the provider asks for when booking. */
  booking_fields?: BookingField[]
  /** Sent with a single service only, like `details`. */
  provider?: PublicProvider
  details?: ServiceField[]
  /** The treatment of a medical service; empty for any other. */
  treatment_phases?: TreatmentPhase[]
}
