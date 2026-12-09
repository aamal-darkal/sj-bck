import { api } from '../../../shared/api/client'
import type { Paginated } from '../../../shared/api/types'
import type { AttentionBooking, AttentionCounts, AttentionFilters } from '../types'

export type AttentionPage = Paginated<AttentionBooking> & { counts: AttentionCounts }

export const adminBookingsApi = {
  async attention(page: number, filters: AttentionFilters): Promise<AttentionPage> {
    const { data } = await api.get<AttentionPage>('/admin/bookings/attention', {
      params: { page, kind: filters.kind || undefined, provider_id: filters.providerId ?? undefined },
    })
    return data
  },
}
