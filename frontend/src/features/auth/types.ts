export type Role = 'tourist' | 'provider' | 'admin'

export type AccountStatus = 'pending' | 'approved' | 'rejected'

export type ProviderProfile = {
  id: number
  main_category_id: number
  main_category_name?: string
  business_name: string
  description: string
  governorate_id?: number | null
  latitude?: string | null
  longitude?: string | null
  account_status: AccountStatus
  review_note: string | null
  sub_category_ids?: number[]
  user?: User
}

export type User = {
  id: number
  name: string
  email: string
  role: Role
  /** The one admin who may promote tourists to admin and remove admins. */
  is_main_admin: boolean
  status: 'active' | 'blocked'
  email_verified: boolean
  provider?: ProviderProfile | null
}

export type AuthResponse = {
  data: User
  token: string
}
