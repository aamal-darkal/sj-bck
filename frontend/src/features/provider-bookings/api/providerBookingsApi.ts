import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { Booking, BookingStatus } from '../../bookings/types'
import type { ProviderBookingSummary } from '../types'

export const providerBookingsApi = {
  async list(page: number, status: BookingStatus | ''): Promise<Paginated<Booking>> {
    const { data } = await api.get<Paginated<Booking>>('/provider/bookings', { params: { page, status: status || undefined } })
    return data
  },
  async summary(): Promise<ProviderBookingSummary> {
    const { data } = await api.get<Resource<ProviderBookingSummary>>('/provider/bookings/summary')
    return data.data
  },
  async get(id: number): Promise<Booking> {
    const { data } = await api.get<Resource<Booking>>(`/provider/bookings/${id}`)
    return data.data
  },
}
