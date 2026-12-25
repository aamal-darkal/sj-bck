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

/** The stars of all the provider's services together; the average is null while nobody has rated. */
export function useOverallRating() {
  return useQuery({
    queryKey: ['provider-ratings', 'summary'],
    queryFn: providerRatingsApi.summary,
    select: (services) => {
      const stars = [5, 4, 3, 2, 1].map((value) => ({
        stars: value,
        count: services.flatMap((service) => service.stars_distribution).reduce((sum, row) => (row.stars === value ? sum + row.count : sum), 0),
      }))
      const total = stars.reduce((sum, row) => sum + row.count, 0)

      return { stars, total, average: total === 0 ? null : stars.reduce((sum, row) => sum + row.stars * row.count, 0) / total }
    },
  })
}

export function useRatingsSummary() {
  return useQuery({ queryKey: ['provider-ratings', 'summary'], queryFn: providerRatingsApi.summary })
}
