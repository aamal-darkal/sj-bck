import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { AdminComplaint, CloseComplaintInput, ComplaintFilters } from '../types'

export const adminComplaintsApi = {
  async list(page: number, filters: ComplaintFilters): Promise<Paginated<AdminComplaint>> {
    const { data } = await api.get<Paginated<AdminComplaint>>('/admin/complaints', {
      params: { page, status: filters.status || undefined, provider_id: filters.providerId ?? undefined },
    })
    return data
  },
  async get(id: number): Promise<AdminComplaint> {
    const { data } = await api.get<Resource<AdminComplaint>>(`/admin/complaints/${id}`)
    return data.data
  },
  async close(id: number, input: CloseComplaintInput): Promise<AdminComplaint> {
    const { data } = await api.patch<Resource<AdminComplaint>>(`/admin/complaints/${id}`, input)
    return data.data
  },
}
