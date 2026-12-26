import type { TripType } from '../catalog/types'
import type { PublicProvider, ServiceDetail } from '../services/types'

/** A provider as tourists browse it; the rating covers all its visible services. */
export type ProviderCardData = {
  id: number
  business_name: string
  description: string
  main_image_url: string | null
  category_name: string
  governorate_name: string | null
  avg_rating: string | null
  ratings_count: number
  services_count: number
}

export type ProviderDetail = ProviderCardData & { details: PublicProvider; services: ServiceDetail[] }

export type ProviderFilters = {
  page: number
  /** Empty for every trip type. */
  trip_types: TripType[]
  governorate_id: string
  search: string
  interest_id: string
  category_id: string
  sub_category_id: string
}
