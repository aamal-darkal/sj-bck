import { api } from '../../../shared/api/client'
import type { GeoPoint } from '../../../shared/geo/syria'
import type { MapBounds, MapFilters, MapPointsResult } from '../types'

export const mapApi = {
  async points(filters: MapFilters, bounds: MapBounds, near: GeoPoint | null): Promise<MapPointsResult> {
    const { data } = await api.get<MapPointsResult>('/map/points', {
      params: {
        type: filters.type,
        bounds: `${bounds.south},${bounds.west},${bounds.north},${bounds.east}`,
        near: near ? `${near.latitude},${near.longitude}` : undefined,
        radius_km: near ? filters.radius_km : undefined,
        search: filters.search || undefined,
        interest_id: filters.interest_id || undefined,
        governorate_id: filters.governorate_id || undefined,
        outdoor: filters.outdoor || undefined,
        free: filters.free ? 1 : undefined,
        category_id: filters.category_id || undefined,
        sub_category_id: filters.sub_category_id || undefined,
        bookable: filters.bookable ? 1 : undefined,
      },
    })
    return data
  },
}
