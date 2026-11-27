import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { Governorate, Place, PlaceFilters } from '../types'

export const placesApi = {
  async list(filters: PlaceFilters): Promise<Paginated<Place>> {
    const { data } = await api.get<Paginated<Place>>('/places', {
      params: {
        page: filters.page,
        governorate_id: filters.governorate_id || undefined,
        interest_id: filters.interest_id || undefined,
        search: filters.search || undefined,
        outdoor: filters.outdoor || undefined,
        free: filters.free ? 1 : undefined,
        near: filters.near ? `${filters.near.latitude},${filters.near.longitude}` : undefined,
        radius_km: filters.near ? filters.radius_km : undefined,
      },
    })
    return data
  },
  async get(id: number): Promise<Place> {
    const { data } = await api.get<Resource<Place>>(`/places/${id}`)
    return data.data
  },
  async governorates(): Promise<Governorate[]> {
    const { data } = await api.get<Resource<Governorate[]>>('/governorates')
    return data.data
  },
}
