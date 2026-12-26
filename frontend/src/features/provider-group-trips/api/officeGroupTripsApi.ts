import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { BookingAnswerValues } from '../../../shared/forms/bookingFields'
import type { Booking } from '../../bookings/types'
import type { GroupTrip } from '../../group-trips/types'
import type { BookableService, TripRegistrant } from '../types'

export type TripInput = {
  title: string
  program: string
  start_date: string
  end_date: string
  price: number
  capacity: number
}

export type TripBookingInput = {
  service_id: number
  start_date: string
  end_date: string
  persons: number
  answers?: BookingAnswerValues
}

const base = '/provider/group-trips'

export const officeGroupTripsApi = {
  async list(): Promise<GroupTrip[]> {
    const { data } = await api.get<{ data: GroupTrip[] }>(base)
    return data.data
  },
  async get(id: number): Promise<GroupTrip> {
    const { data } = await api.get<Resource<GroupTrip>>(`${base}/${id}`)
    return data.data
  },
  async create(input: TripInput): Promise<GroupTrip> {
    const { data } = await api.post<Resource<GroupTrip>>(base, input)
    return data.data
  },
  async update(id: number, input: TripInput): Promise<GroupTrip> {
    const { data } = await api.put<Resource<GroupTrip>>(`${base}/${id}`, input)
    return data.data
  },
  async remove(id: number): Promise<void> {
    await api.delete(`${base}/${id}`)
  },
  async setStatus(id: number, status: 'open' | 'closed'): Promise<GroupTrip> {
    const { data } = await api.patch<Resource<GroupTrip>>(`${base}/${id}/status`, { status })
    return data.data
  },
  async cancel(id: number, reason: string): Promise<GroupTrip> {
    const { data } = await api.post<Resource<GroupTrip>>(`${base}/${id}/cancel`, { reason })
    return data.data
  },
  async addImage(id: number, file: File): Promise<GroupTrip> {
    const form = new FormData()
    form.append('image', file)
    const { data } = await api.post<Resource<GroupTrip>>(`${base}/${id}/images`, form)
    return data.data
  },
  async removeImage(id: number, imageId: number): Promise<GroupTrip> {
    const { data } = await api.delete<Resource<GroupTrip>>(`${base}/${id}/images/${imageId}`)
    return data.data
  },
  async reorderImages(id: number, imageIds: number[]): Promise<GroupTrip> {
    const { data } = await api.put<Resource<GroupTrip>>(`${base}/${id}/images/order`, { image_ids: imageIds })
    return data.data
  },
  async registrants(id: number): Promise<TripRegistrant[]> {
    const { data } = await api.get<{ data: TripRegistrant[] }>(`${base}/${id}/registrations`)
    return data.data
  },
  async bookings(id: number): Promise<Booking[]> {
    const { data } = await api.get<{ data: Booking[] }>(`${base}/${id}/bookings`)
    return data.data
  },
  async book(id: number, input: TripBookingInput): Promise<Booking> {
    const { data } = await api.post<Resource<Booking>>(`${base}/${id}/bookings`, input)
    return data.data
  },
  async cancelBooking(tripId: number, bookingId: number): Promise<Booking> {
    const { data } = await api.post<Resource<Booking>>(`${base}/${tripId}/bookings/${bookingId}/cancel`)
    return data.data
  },
  async bookableServices(search: string): Promise<BookableService[]> {
    const { data } = await api.get<Paginated<BookableService>>('/services', { params: { bookable: 1, search: search || undefined } })
    return data.data
  },
}
