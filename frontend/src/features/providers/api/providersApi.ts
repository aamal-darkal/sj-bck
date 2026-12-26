import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { ProviderCardData, ProviderDetail, ProviderFilters } from '../types'

export const providersApi = {
  async list(filters: ProviderFilters): Promise<Paginated<ProviderCardData>> {
    const { data } = await api.get<Paginated<ProviderCardData>>('/providers', {
      params: {
        page: filters.page,
        trip_types: filters.trip_types.length > 0 ? filters.trip_types : undefined,
        governorate_id: filters.governorate_id || undefined,
        search: filters.search || undefined,
        interest_id: filters.interest_id || undefined,
        category_id: filters.category_id || undefined,
        sub_category_id: filters.sub_category_id || undefined,
      },
    })
    return data
  },
  async get(id: number): Promise<ProviderDetail> {
    const { data } = await api.get<Resource<ProviderDetail>>(`/providers/${id}`)
    return data.data
  },
}
