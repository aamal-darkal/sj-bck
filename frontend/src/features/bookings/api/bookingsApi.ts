import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { BookingAnswerValues } from '../../../shared/forms/bookingFields'
import type { Booking } from '../types'

export type BookingInput = {
  service_id: number
  plan_item_id: number | null
  plan_id?: number
  create_plan?: boolean
  start_date: string
  end_date: string
  persons: number
  answers?: BookingAnswerValues
}

export const bookingsApi = {
  async list(page: number): Promise<Paginated<Booking>> {
    const { data } = await api.get<Paginated<Booking>>('/bookings', { params: { page } })
    return data
  },
  async get(id: number): Promise<Booking> {
    const { data } = await api.get<Resource<Booking>>(`/bookings/${id}`)
    return data.data
  },
  async create(input: BookingInput): Promise<Booking> {
    const { data } = await api.post<Resource<Booking>>('/bookings', input)
    return data.data
  },
  async cancel(id: number): Promise<Booking> {
    const { data } = await api.post<Resource<Booking>>(`/bookings/${id}/cancel`)
    return data.data
  },
}
