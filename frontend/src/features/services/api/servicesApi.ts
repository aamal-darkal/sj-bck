import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { ServiceDetail } from '../types'

export const servicesApi = {
  async get(id: number): Promise<ServiceDetail> {
    const { data } = await api.get<Resource<ServiceDetail>>(`/services/${id}`)
    return data.data
  },
}
