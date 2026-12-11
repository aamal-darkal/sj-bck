import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { GroupTrip, GroupTripFilters, GroupTripRegistration } from '../types'

export const groupTripsApi = {
  async list(filters: GroupTripFilters, page: number): Promise<Paginated<GroupTrip>> {
    const params = {
      page,
      ...(filters.status && { status: filters.status }),
      ...(filters.search && { search: filters.search }),
      ...(filters.from && { from: filters.from }),
      ...(filters.to && { to: filters.to }),
    }
    const { data } = await api.get<Paginated<GroupTrip>>('/group-trips', { params })
    return data
  },
  async get(id: number): Promise<GroupTrip> {
    const { data } = await api.get<Resource<GroupTrip>>(`/group-trips/${id}`)
    return data.data
  },
  async myRegistration(tripId: number): Promise<GroupTripRegistration | null> {
    const { data } = await api.get<Resource<GroupTripRegistration | null>>(`/group-trips/${tripId}/my-registration`)
    return data.data
  },
  async register(tripId: number, persons: number): Promise<GroupTripRegistration> {
    const { data } = await api.put<Resource<GroupTripRegistration>>(`/group-trips/${tripId}/my-registration`, { persons })
    return data.data
  },
  async cancel(tripId: number): Promise<GroupTripRegistration> {
    const { data } = await api.delete<Resource<GroupTripRegistration>>(`/group-trips/${tripId}/my-registration`)
    return data.data
  },
  async myRegistrations(): Promise<GroupTripRegistration[]> {
    const { data } = await api.get<{ data: GroupTripRegistration[] }>('/group-trip-registrations')
    return data.data
  },
}
