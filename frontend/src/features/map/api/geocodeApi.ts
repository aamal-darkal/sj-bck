import { api } from '../../../shared/api/client'
import type { PlaceSearch } from '../types'

export const geocodeApi = {
  /** Place-name search inside Syria; for admin and provider pages only. */
  async search(query: string): Promise<PlaceSearch> {
    const { data } = await api.get<{ data: PlaceSearch['results']; meta: { status: PlaceSearch['status'] } }>('/geocode', { params: { q: query } })
    return { results: data.data, status: data.meta.status }
  },
}
