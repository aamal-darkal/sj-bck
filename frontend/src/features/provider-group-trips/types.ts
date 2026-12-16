import type { BookingField } from '../../shared/forms/bookingFields'

export type TripRegistrant = {
  id: number
  name: string
  email: string
  phone: string | null
  persons: number
  price_per_person: string
  total_price: string
  registered_at: string | null
}

export type BookableService = {
  id: number
  name: string
  provider_name?: string
  price: string
  pricing_unit: string
  booking_fields?: BookingField[]
}

export const perNightWarning =
  'تنبيه: يتجاهل سعر الخدمات المحسوبة «لليلة» عدد الأشخاص. حجز عدد كبير في غرفة واحدة يُسعَّر كغرفة واحدة، فتحقق من السعر مع المزوّد.'
