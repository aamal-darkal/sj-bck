import type { ActivityLevel } from '../../shared/activity/activity'

export type PlaceImage = {
  id: number
  url: string
  author: string
  license: string
  license_url: string | null
  source_url: string | null
  sort_order: number
}

export type PlaceHour = {
  day_of_week: number
  opens_at: string
  closes_at: string
}

export type Place = {
  id: number
  name: string
  description: string | null
  governorate_id: number
  governorate_name?: string
  latitude: string
  longitude: string
  is_always_open: boolean
  estimated_duration_minutes: number | null
  activity_level?: ActivityLevel | null
  entry_price: string | null
  is_outdoor: boolean
  avg_rating: string | null
  ratings_count: number
  is_active: boolean
  main_image_url: string | null
  interests?: { id: number; short_name: string }[]
  working_hours?: PlaceHour[]
  images?: PlaceImage[]
}

export type Governorate = {
  id: number
  name: string
}

/** The filters of the places and services page. */
export type ExploreFilters = PlaceFilters & {
  show_places: boolean
  show_services: boolean
  tourism: boolean
  medical: boolean
  educational: boolean
  category_id: string
  sub_category_id: string
}

export type PlaceFilters = {
  page: number
  governorate_id: string
  interest_id: string
  search: string
  outdoor: '' | '1' | '0'
  free: boolean
}
