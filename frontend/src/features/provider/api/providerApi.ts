import { api } from '../../../shared/api/client'
import type { AuthResponse } from '../../auth/types'

export type RegisterProviderInput = {
  name: string
  email: string
  password: string
  password_confirmation: string
  business_name: string
  description: string
  main_category_id: number
  sub_category_ids: number[]
}

export const providerApi = {
  async register(input: RegisterProviderInput): Promise<AuthResponse> {
    const { data } = await api.post<AuthResponse>('/auth/register/provider', input)
    return data
  },
}
