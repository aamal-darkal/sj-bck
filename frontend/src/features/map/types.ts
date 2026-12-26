export type MapPointType = 'place' | 'provider'

export type MapPoint = {
  id: number
  type: MapPointType
  name: string
  latitude: number
  longitude: number
  avg_rating: string | null
  ratings_count: number
  tags: string[]
}

export type MapPointsResult = {
  data: MapPoint[]
  meta: { truncated: boolean; limit: number }
}

export type MapBounds = { south: number; west: number; north: number; east: number }

export type MapKind = 'both' | 'places' | 'services'

export type MapFilters = {
  /** Only points around the user, up to radius_km away. */
  nearby: boolean
  radius_km: number
  type: MapKind
  search: string
  interest_id: string
  governorate_id: string
  outdoor: '' | '1' | '0'
  free: boolean
  category_id: string
  sub_category_id: string
  bookable: boolean
}

export const pointKey = (point: Pick<MapPoint, 'type' | 'id'>) => `${point.type}:${point.id}`

export type RouteResult = {
  geometry: { type: 'LineString'; coordinates: [number, number][] }
  distance_km: number
  duration_minutes: number
  approximate: boolean
}

export type PlaceSearchResult = {
  display_name: string
  latitude: number
  longitude: number
}

export type PlaceSearch = {
  results: PlaceSearchResult[]
  status: 'ok' | 'busy' | 'unavailable'
}

/** A function that looks a place up by name; passing one to the picker turns the name search on. */
export type PlaceSearcher = (query: string) => Promise<PlaceSearch>
