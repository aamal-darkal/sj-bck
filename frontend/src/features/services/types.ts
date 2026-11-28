export type PricingUnit = 'per_night' | 'per_person' | 'per_session' | 'per_day' | 'fixed'

export const pricingUnitLabels: Record<PricingUnit, string> = {
  per_night: 'لليلة',
  per_person: 'للشخص',
  per_session: 'للجلسة',
  per_day: 'لليوم',
  fixed: 'سعر ثابت',
}

/** A publicly visible service as tourists see it. */
export type ServiceDetail = {
  id: number
  name: string
  template_name?: string
  provider_name?: string
  price: string
  pricing_unit: PricingUnit
  estimated_duration_minutes: number | null
  avg_rating: string | null
  ratings_count: number
  bookable?: boolean
}
