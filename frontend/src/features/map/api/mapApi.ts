import { api } from '../../../shared/api/client'
import type { MapBounds, MapFilters, MapPointsResult } from '../types'

export const mapApi = {
  async points(filters: MapFilters, bounds: MapBounds): Promise<MapPointsResult> {
    const { data } = await api.get<MapPointsResult>('/map/points', {
      params: {
        type: filters.type,
        bounds: `${bounds.south},${bounds.west},${bounds.north},${bounds.east}`,
        search: filters.search || undefined,
        interest_id: filters.interest_id || undefined,
        governorate_id: filters.governorate_id || undefined,
        outdoor: filters.outdoor || undefined,
        free: filters.free ? 1 : undefined,
        category_id: filters.category_id || undefined,
        bookable: filters.bookable ? 1 : undefined,
      },
    })
    return data
  },
}
