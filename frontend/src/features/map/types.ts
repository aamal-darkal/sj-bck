export type MapPointType = 'place' | 'service'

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
  type: MapKind
  search: string
  interest_id: string
  governorate_id: string
  outdoor: '' | '1' | '0'
  free: boolean
  category_id: string
  bookable: boolean
}

export const pointKey = (point: Pick<MapPoint, 'type' | 'id'>) => `${point.type}:${point.id}`
