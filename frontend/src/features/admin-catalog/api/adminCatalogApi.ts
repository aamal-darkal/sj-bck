import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { Category, CategoryTripType, ComplaintReason, Interest, SubCategory, TransportMode } from '../../catalog/types'

export type CategoryInput = { name: string; offers_group_trips: boolean; trip_types: CategoryTripType[] }
export type InterestInput = Omit<Interest, 'id'>
export type TransportModeInput = { name: string; price_per_km: number; capacity: number }
export type ComplaintReasonInput = Omit<ComplaintReason, 'id'>

async function post<T>(url: string, body: unknown): Promise<T> {
  const { data } = await api.post<Resource<T>>(url, body)
  return data.data
}

async function put<T>(url: string, body: unknown): Promise<T> {
  const { data } = await api.put<Resource<T>>(url, body)
  return data.data
}

async function remove(url: string): Promise<void> {
  await api.delete(url)
}

export const adminCatalogApi = {
  categories: {
    create: (input: CategoryInput) => post<Category>('/admin/categories', input),
    update: (id: number, input: CategoryInput) => put<Category>(`/admin/categories/${id}`, input),
    remove: (id: number) => remove(`/admin/categories/${id}`),
  },
  subCategories: {
    create: (categoryId: number, name: string) => post<SubCategory>(`/admin/categories/${categoryId}/sub-categories`, { name }),
    update: (id: number, name: string) => put<SubCategory>(`/admin/sub-categories/${id}`, { name }),
    remove: (id: number) => remove(`/admin/sub-categories/${id}`),
  },
  interests: {
    async list(): Promise<Interest[]> {
      const { data } = await api.get<Resource<Interest[]>>('/admin/interests')
      return data.data
    },
    create: (input: InterestInput) => post<Interest>('/admin/interests', input),
    update: (id: number, input: InterestInput) => put<Interest>(`/admin/interests/${id}`, input),
  },
  transportModes: {
    create: (input: TransportModeInput) => post<TransportMode>('/admin/transport-modes', input),
    update: (id: number, input: TransportModeInput) => put<TransportMode>(`/admin/transport-modes/${id}`, input),
    remove: (id: number) => remove(`/admin/transport-modes/${id}`),
  },
  complaintReasons: {
    create: (input: ComplaintReasonInput) => post<ComplaintReason>('/admin/complaint-reasons', input),
    update: (id: number, input: ComplaintReasonInput) => put<ComplaintReason>(`/admin/complaint-reasons/${id}`, input),
    remove: (id: number) => remove(`/admin/complaint-reasons/${id}`),
  },
}
