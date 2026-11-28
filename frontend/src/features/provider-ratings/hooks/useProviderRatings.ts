import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { providerRatingsApi } from '../api/providerRatingsApi'

export function useProviderRatings() {
  const [page, setPage] = useState(1)
  const [serviceId, setServiceId] = useState<number | null>(null)
  const query = useQuery({
    queryKey: ['provider-ratings', 'list', page, serviceId],
    queryFn: () => providerRatingsApi.list(page, serviceId),
    placeholderData: keepPreviousData,
  })

  return {
    query,
    serviceId,
    goToPage: setPage,
    filterByService: (value: number | null) => {
      setServiceId(value)
      setPage(1)
    },
  }
}

export function useRatingsSummary() {
  return useQuery({ queryKey: ['provider-ratings', 'summary'], queryFn: providerRatingsApi.summary })
}
