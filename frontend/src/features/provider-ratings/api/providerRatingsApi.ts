import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { PublicRating } from '../../ratings/types'
import type { ServiceRatingSummary } from '../types'

export const providerRatingsApi = {
  async list(page: number, serviceId: number | null): Promise<Paginated<PublicRating>> {
    const { data } = await api.get<Paginated<PublicRating>>('/provider/ratings', { params: { page, service_id: serviceId ?? undefined } })
    return data
  },
  async summary(): Promise<ServiceRatingSummary[]> {
    const { data } = await api.get<Resource<ServiceRatingSummary[]>>('/provider/ratings/summary')
    return data.data
  },
}
