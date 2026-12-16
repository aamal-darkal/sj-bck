export type TripType = 'tourism' | 'medical' | 'educational'

export const tripTypeLabels: Record<TripType, string> = {
  tourism: 'سياحية',
  medical: 'علاجية',
  educational: 'تعليمية',
}

export type SubCategory = {
  id: number
  category_id: number
  name: string
}

export type CategoryTripType = {
  trip_type: TripType
  is_anchor: boolean
}

export type Category = {
  id: number
  name: string
  /** Providers of this category (tourism offices) may publish group trips. */
  offers_group_trips: boolean
  trip_types: CategoryTripType[]
  sub_categories: SubCategory[]
}

export type Interest = {
  id: number
  short_name: string
  question_text: string
  is_active: boolean
}

export type TransportMode = {
  id: number
  name: string
  price_per_km: string
  capacity: number
}

export type ComplaintReason = {
  id: number
  label: string
}
