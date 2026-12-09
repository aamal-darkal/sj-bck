import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { adminStatisticsApi } from '../api/adminStatisticsApi'
import type { StatisticsRange } from '../types'

/** The dashboard numbers; the range changes only the booking figures, so the old numbers stay while it loads. */
export function useAdminStatistics() {
  const [days, setDays] = useState<StatisticsRange>(30)
  const query = useQuery({
    queryKey: ['admin', 'statistics', days],
    queryFn: () => adminStatisticsApi.get(days),
    placeholderData: keepPreviousData,
  })

  return { query, days, setDays }
}
