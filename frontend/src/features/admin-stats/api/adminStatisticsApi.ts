import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { AdminStatistics, StatisticsRange } from '../types'

export const adminStatisticsApi = {
  async get(days: StatisticsRange): Promise<AdminStatistics> {
    const { data } = await api.get<Resource<AdminStatistics>>('/admin/statistics', { params: { days } })
    return data.data
  },
}
