import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { adminRatingsApi } from '../api/adminRatingsApi'
import type { AdminRating, HiddenFilter } from '../types'

const ratingsKey = ['admin', 'ratings'] as const

export function useAdminRatings() {
  const [searchParams] = useSearchParams()
  const [page, setPage] = useState(1)
  const [hidden, setHidden] = useState((searchParams.get('hidden') ?? '') as HiddenFilter)
  const query = useQuery({
    queryKey: [...ratingsKey, page, hidden],
    queryFn: () => adminRatingsApi.list(page, hidden),
    placeholderData: keepPreviousData,
  })

  return {
    query,
    hidden,
    goToPage: setPage,
    filterByHidden: (value: HiddenFilter) => {
      setHidden(value)
      setPage(1)
    },
  }
}

/** Hide a visible comment or restore a hidden one. */
export function useToggleRatingComment() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (rating: AdminRating) => (rating.is_hidden ? adminRatingsApi.restore(rating.id) : adminRatingsApi.hide(rating.id)),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ratingsKey }),
  })
}
