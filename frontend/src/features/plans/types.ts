import type { TreatmentPhase } from '../../shared/activity/activity'
import type { BookingField } from '../../shared/forms/bookingFields'
import type { BookingStatus } from '../bookings/types'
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
  service: { id: number; name: string; provider_name: string | null; latitude?: string | null; longitude?: string | null; pricing_unit: string; price: string; bookable?: boolean | null; booking_fields?: BookingField[] } | null
  booking?: { id: number; status: BookingStatus } | null
  distance_km_from_prev: string | null
  transport_cost: string | null
  item_cost: string | null
}

export type CommitmentKind = 'medical_appointment' | 'study_period' | 'other'

export const commitmentKindLabels: Record<CommitmentKind, string> = {
  medical_appointment: 'موعد علاجي',
  study_period: 'فترة دراسة',
  other: 'موعد آخر',
}

export type PlanCommitment = {
  id: number
  title: string
  kind: CommitmentKind
  source: 'service' | 'manual'
  service_id: number | null
  day_no: number
  date: string
  start_time: string
  end_time: string
}

export type PlanLeg = {
  to_item_id: number | null
  to_commitment_id: number | null
  distance_km: number
  duration_minutes: number
  cost: number | null
  approximate: boolean
}

export type PlanWarning = {
  code: 'outside_opening_hours' | 'unknown_prices' | 'no_transport_mode' | 'approximate_distance' | 'over_budget' | 'commitment_conflict' | 'treatment_day_unavailable' | 'session_price' | 'activity_not_allowed' | 'stay_during_rest' | 'treatment_exceeds_trip'
  message: string
  item_id?: number
  commitment_id?: number
}

export type PlanCost = {
  items_cost: number
  anchor_cost: number | null
  transport_km: number
  vehicles: number | null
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
  transport_mode: { id: number; name: string; price_per_km: string; capacity?: number } | null
  anchor_service_id?: number | null
  /** The plan day on which the treatment of a medical trip starts. */
  treatment_day?: number | null
  /** Whether any service of the plan already has an active booking. */
  has_booked_service?: boolean
  anchor_service?: { id: number; name: string; provider_name: string | null; pricing_unit: string; price: string; bookable?: boolean | null; booking_fields?: BookingField[]; treatment_phases?: TreatmentPhase[] } | null
  start_latitude: string | null
  start_longitude: string | null
  cost_min: string | null
  cost_max: string | null
  items?: PlanItem[]
  commitments?: PlanCommitment[]
  cost?: PlanCost
}

export type PublicService = {
  id: number
  name: string
  template_name?: string
  provider_name?: string
  price: string
  pricing_unit: string
  treatment_phases?: TreatmentPhase[]
}

/** A medical or educational plan starts with its hospital or institute; other items come after it. */
export function needsAnchor(plan: Plan): boolean {
  return plan.trip_type !== 'tourism' && !plan.anchor_service_id
}
