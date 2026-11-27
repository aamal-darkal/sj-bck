import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { BookingConfig, ConnectionResult, Integration } from '../types'

/** An empty auth_token keeps the saved one; only remove_token: true removes it. */
export type IntegrationInput = Omit<Integration, 'has_token' | 'updated_at'> & { auth_token: string | null; remove_token?: boolean }

export const integrationApi = {
  async get(): Promise<Integration | null> {
    const { data } = await api.get<Resource<Integration | null>>('/provider/integration')
    return data.data
  },
  async save(input: IntegrationInput): Promise<{ integration: Integration; warning: string | null }> {
    const { data } = await api.put<Resource<Integration> & { meta?: { warning: string | null } }>('/provider/integration', input)
    return { integration: data.data, warning: data.meta?.warning ?? null }
  },
  async remove(): Promise<void> {
    await api.delete('/provider/integration')
  },
  async test(): Promise<ConnectionResult> {
    const { data } = await api.post<Resource<ConnectionResult>>('/provider/integration/test')
    return data.data
  },
  async getBookingConfig(serviceId: number): Promise<BookingConfig | null> {
    const { data } = await api.get<Resource<BookingConfig | null>>(`/provider/services/${serviceId}/booking-config`)
    return data.data
  },
  async saveBookingConfig(serviceId: number, input: BookingConfig): Promise<BookingConfig> {
    const { data } = await api.put<Resource<BookingConfig>>(`/provider/services/${serviceId}/booking-config`, input)
    return data.data
  },
  async removeBookingConfig(serviceId: number): Promise<void> {
    await api.delete(`/provider/services/${serviceId}/booking-config`)
  },
}
