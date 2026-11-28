import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { Complaint, ComplaintInput } from '../types'

export const complaintsApi = {
  async list(page: number): Promise<Paginated<Complaint>> {
    const { data } = await api.get<Paginated<Complaint>>('/complaints', { params: { page } })
    return data
  },
  async create(input: ComplaintInput): Promise<Complaint> {
    const { data } = await api.post<Resource<Complaint>>('/complaints', input)
    return data.data
  },
}
