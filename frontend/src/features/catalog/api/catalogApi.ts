import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { Category } from '../types'

export const catalogApi = {
  async categories(): Promise<Category[]> {
    const { data } = await api.get<Resource<Category[]>>('/categories')
    return data.data
  },
}
