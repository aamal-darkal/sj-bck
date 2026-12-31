import type { ActivityLevel } from '../../../shared/activity/activity'
import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { WeeklyHour } from '../../../shared/hours/weeklyHours'
import type { Place } from '../../places/types'

export type AdminPlaceFilters = {
  page: number
  governorate_id: string
  is_active: '' | '1' | '0'
  search: string
}

export type PlaceInput = {
  governorate_id: number
  name: string
  description: string | null
  latitude: number
  longitude: number
  is_always_open: boolean
  hours: WeeklyHour[]
  estimated_duration_minutes: number | null
  activity_level: ActivityLevel
  entry_price: number | null
  is_outdoor: boolean
  is_active: boolean
  interest_ids: number[]
}

export type ImageCredits = {
  author: string
  license: string
  license_url: string | null
  source_url: string | null
}

async function placeRequest(method: 'post' | 'put', url: string, body: unknown): Promise<Place> {
  const { data } = await api.request<Resource<Place>>({ method, url, data: body })
  return data.data
}

export const adminPlacesApi = {
  async list(filters: AdminPlaceFilters): Promise<Paginated<Place>> {
    const { data } = await api.get<Paginated<Place>>('/admin/places', {
      params: {
        page: filters.page,
        governorate_id: filters.governorate_id || undefined,
        is_active: filters.is_active || undefined,
        search: filters.search || undefined,
      },
    })
    return data
  },
  async get(id: number): Promise<Place> {
    const { data } = await api.get<Resource<Place>>(`/admin/places/${id}`)
    return data.data
  },
  create: (input: PlaceInput) => placeRequest('post', '/admin/places', input),
  update: (id: number, input: PlaceInput) => placeRequest('put', `/admin/places/${id}`, input),
  async remove(id: number): Promise<void> {
    await api.delete(`/admin/places/${id}`)
  },
  uploadImage(placeId: number, file: File, credits: ImageCredits): Promise<Place> {
    const form = new FormData()
    form.append('image', file)
    Object.entries(credits).forEach(([key, value]) => value !== null && form.append(key, value))
    return placeRequest('post', `/admin/places/${placeId}/images`, form)
  },
  updateImage: (imageId: number, credits: ImageCredits) => placeRequest('put', `/admin/place-images/${imageId}`, credits),
  async removeImage(imageId: number): Promise<Place> {
    const { data } = await api.delete<Resource<Place>>(`/admin/place-images/${imageId}`)
    return data.data
  },
  reorderImages: (placeId: number, imageIds: number[]) => placeRequest('put', `/admin/places/${placeId}/images/order`, { image_ids: imageIds }),
  setMainImage: (placeId: number, imageId: number) => placeRequest('put', `/admin/places/${placeId}/main-image`, { image_id: imageId }),
}
