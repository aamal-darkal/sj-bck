import type { ProviderProfile } from '../auth/types'

export const contactTypes = ['phone', 'whatsapp', 'telegram', 'website'] as const

export type ContactType = (typeof contactTypes)[number]

export const contactTypeLabels: Record<ContactType, string> = {
  phone: 'هاتف',
  whatsapp: 'واتساب',
  telegram: 'تلغرام',
  website: 'موقع إلكتروني',
}

export type ProfileContact = {
  id?: number
  type: ContactType
  value: string
  is_primary: boolean
  is_public: boolean
}

export type WorkingHour = {
  day_of_week: number
  opens_at: string
  closes_at: string
}

export type ProfileImage = {
  id: number
  url: string
  sort_order: number
}

export type FullProfile = ProviderProfile & {
  main_category_name: string
  main_image_url: string | null
  sub_category_ids: number[]
  interest_ids: number[]
  contacts: ProfileContact[]
  working_hours: WorkingHour[]
  images: ProfileImage[]
}
