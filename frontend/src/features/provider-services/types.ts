export const pricingUnits = ['per_night', 'per_person', 'per_session', 'per_day', 'fixed'] as const

export type PricingUnit = (typeof pricingUnits)[number]

export const pricingUnitLabels: Record<PricingUnit, string> = {
  per_night: 'لليلة',
  per_person: 'للشخص',
  per_session: 'للجلسة',
  per_day: 'لليوم',
  fixed: 'سعر ثابت',
}

export type PeriodKind = 'commitment' | 'free'

export const periodKindLabels: Record<PeriodKind, string> = {
  commitment: 'موعد أو دوام',
  free: 'استراحة أو عطلة',
}

/** Same numbering as the backend: 0 = Saturday … 6 = Friday. */
export const weekdayLabels = ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة']

export type ServicePeriod = {
  id: number
  kind: PeriodKind
  day_of_week: number | null
  start_date: string | null
  end_date: string | null
  start_time: string
  end_time: string
  note: string | null
}

export type FieldValue = string | number | boolean | null

export type ProviderService = {
  id: number
  template_id: number
  template_name?: string
  name: string
  price: string
  pricing_unit: PricingUnit
  latitude: string | null
  longitude: string | null
  estimated_duration_minutes: number | null
  avg_rating: string
  is_visible: boolean
  is_in_use?: boolean
  interest_ids?: number[]
  values?: Record<string, FieldValue>
  periods?: ServicePeriod[]
}
