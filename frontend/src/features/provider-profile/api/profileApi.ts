import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { FullProfile, ProfileContact, WorkingHour } from '../types'

export type DetailsInput = {
  business_name: string
  description: string
  governorate_id: number | null
  /** Moves every service to the governorate, not only the ones that have none. */
  apply_governorate_to_services: boolean
  latitude: number | null
  longitude: number | null
  sub_category_ids: number[]
  interest_ids: number[]
}

async function send(method: 'put' | 'post' | 'delete', url: string, body?: unknown): Promise<FullProfile> {
  const { data } = await api.request<Resource<FullProfile>>({ method, url, data: body })
  return data.data
}

function imageForm(file: File): FormData {
  const form = new FormData()
  form.append('image', file)
  return form
}

export const profileApi = {
  async get(): Promise<FullProfile> {
    const { data } = await api.get<Resource<FullProfile>>('/provider/profile')
    return data.data
  },
  updateDetails: (input: DetailsInput) => send('put', '/provider/profile', input),
  updateContacts: (contacts: ProfileContact[]) => send('put', '/provider/contacts', { contacts }),
  updateHours: (hours: WorkingHour[]) => send('put', '/provider/working-hours', { hours }),
  uploadMainImage: (file: File) => send('post', '/provider/main-image', imageForm(file)),
  removeMainImage: () => send('delete', '/provider/main-image'),
  addImage: (file: File) => send('post', '/provider/images', imageForm(file)),
  removeImage: (id: number) => send('delete', `/provider/images/${id}`),
  reorderImages: (imageIds: number[]) => send('put', '/provider/images/order', { image_ids: imageIds }),
}
