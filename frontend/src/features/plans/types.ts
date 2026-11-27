import type { TripType } from '../catalog/types'

export type PlanItemType = 'place' | 'service' | 'stay' | 'free_time'

export const itemTypeLabels: Record<PlanItemType | 'commitment', string> = {
  place: 'زيارة مكان',
  service: 'خدمة',
  stay: 'إقامة',
  free_time: 'وقت حر',
  commitment: 'التزام',
}

export type PlanItem = {
  id: number
  item_type: PlanItemType | 'commitment'
  day_no: number
  end_day_no: number | null
  sort_order: number
  start_time: string
  end_time: string
  place: { id: number; name: string; latitude: string; longitude: string } | null
  service: { id: number; name: string; provider_name: string | null; pricing_unit: string; price: string } | null
  distance_km_from_prev: string | null
  transport_cost: string | null
  item_cost: string | null
}

export type PlanLeg = {
  to_item_id: number | null
  distance_km: number
  duration_minutes: number
  cost: number | null
  approximate: boolean
}

export type PlanWarning = {
  code: 'outside_opening_hours' | 'unknown_prices' | 'no_transport_mode' | 'approximate_distance' | 'over_budget'
  message: string
  item_id?: number
}

export type PlanCost = {
  items_cost: number
  transport_km: number
  transport_cost: number | null
  cost_min: number
  cost_max: number
  budget: string | null
  days: { day_no: number; date: string; legs: PlanLeg[] }[]
  warnings: PlanWarning[]
}

export type Plan = {
  id: number
  title: string
  trip_type: TripType
  start_date: string
  duration_days: number
  travellers: number
  budget: string | null
  transport_mode_id: number | null
  transport_mode: { id: number; name: string; price_per_km: string } | null
  start_latitude: string | null
  start_longitude: string | null
  cost_min: string | null
  cost_max: string | null
  items?: PlanItem[]
  cost?: PlanCost
}

export type PublicService = {
  id: number
  name: string
  template_name?: string
  provider_name?: string
  price: string
  pricing_unit: string
}
