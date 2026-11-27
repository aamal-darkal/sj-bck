import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { Plan, PlanItemType, PublicService } from '../types'

export type PlanInput = {
  title: string
  trip_type: Plan['trip_type']
  start_date: string
  duration_days: number
  travellers: number
  budget: number | null
  transport_mode_id: number | null
  start_latitude: number | null
  start_longitude: number | null
}

export type PlanItemInput = {
  item_type: PlanItemType
  day_no: number
  end_day_no?: number
  place_id?: number
  service_id?: number
  start_time: string
  end_time: string
}

async function send(method: 'post' | 'put' | 'delete', url: string, body?: unknown): Promise<Plan> {
  const { data } = await api.request<Resource<Plan>>({ method, url, data: body })
  return data.data
}

export const plansApi = {
  async list(page: number): Promise<Paginated<Plan>> {
    const { data } = await api.get<Paginated<Plan>>('/plans', { params: { page } })
    return data
  },
  async get(id: number): Promise<Plan> {
    const { data } = await api.get<Resource<Plan>>(`/plans/${id}`)
    return data.data
  },
  create: (input: PlanInput) => send('post', '/plans', input),
  update: (id: number, input: PlanInput) => send('put', `/plans/${id}`, input),
  async remove(id: number): Promise<void> {
    await api.delete(`/plans/${id}`)
  },
  addItem: (planId: number, input: PlanItemInput) => send('post', `/plans/${planId}/items`, input),
  updateItem: (itemId: number, input: PlanItemInput) => send('put', `/plan-items/${itemId}`, input),
  removeItem: (itemId: number) => send('delete', `/plan-items/${itemId}`),
  async searchServices(search: string): Promise<PublicService[]> {
    const { data } = await api.get<Paginated<PublicService>>('/services', { params: { search: search || undefined } })
    return data.data
  },
}
