import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { InterestAnswer, SavedPhone } from '../types'

export type InterestAnswerInput = { interest_id: number; answer: boolean }

export const touristProfileApi = {
  async interests(): Promise<InterestAnswer[]> {
    const { data } = await api.get<Resource<InterestAnswer[]>>('/profile/interests')
    return data.data
  },
  async saveInterests(answers: InterestAnswerInput[]): Promise<InterestAnswer[]> {
    const { data } = await api.put<Resource<InterestAnswer[]>>('/profile/interests', { answers })
    return data.data
  },
  async phone(): Promise<SavedPhone | null> {
    const { data } = await api.get<Resource<SavedPhone | null>>('/profile/phone')
    return data.data
  },
  async savePhone(value: string | null): Promise<SavedPhone | null> {
    const { data } = await api.put<Resource<SavedPhone | null>>('/profile/phone', { value })
    return data.data
  },
}
