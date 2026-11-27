import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { AccountStatus, ProviderProfile } from '../../auth/types'

export type ReviewInput = {
  account_status: Exclude<AccountStatus, 'pending'>
  review_note?: string
}

export const adminProvidersApi = {
  async list(accountStatus: AccountStatus, page: number): Promise<Paginated<ProviderProfile>> {
    const { data } = await api.get<Paginated<ProviderProfile>>('/admin/providers', {
      params: { account_status: accountStatus, page },
    })
    return data
  },
  async review(providerId: number, input: ReviewInput): Promise<ProviderProfile> {
    const { data } = await api.patch<Resource<ProviderProfile>>(`/admin/providers/${providerId}/review`, input)
    return data.data
  },
}
