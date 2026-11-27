import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { Category, ComplaintReason, Interest, TransportMode } from '../types'

export const catalogApi = {
  async categories(): Promise<Category[]> {
    const { data } = await api.get<Resource<Category[]>>('/categories')
    return data.data
  },
  async interests(): Promise<Interest[]> {
    const { data } = await api.get<Resource<Interest[]>>('/interests')
    return data.data
  },
  async transportModes(): Promise<TransportMode[]> {
    const { data } = await api.get<Resource<TransportMode[]>>('/transport-modes')
    return data.data
  },
  async complaintReasons(): Promise<ComplaintReason[]> {
    const { data } = await api.get<Resource<ComplaintReason[]>>('/complaint-reasons')
    return data.data
  },
}
