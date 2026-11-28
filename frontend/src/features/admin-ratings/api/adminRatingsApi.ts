import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { AdminRating, HiddenFilter } from '../types'

export const adminRatingsApi = {
  async list(page: number, hidden: HiddenFilter): Promise<Paginated<AdminRating>> {
    const { data } = await api.get<Paginated<AdminRating>>('/admin/ratings', { params: { page, hidden: hidden || undefined } })
    return data
  },
  async hide(id: number): Promise<AdminRating> {
    const { data } = await api.patch<Resource<AdminRating>>(`/admin/ratings/${id}/hide`)
    return data.data
  },
  async restore(id: number): Promise<AdminRating> {
    const { data } = await api.patch<Resource<AdminRating>>(`/admin/ratings/${id}/restore`)
    return data.data
  },
}
