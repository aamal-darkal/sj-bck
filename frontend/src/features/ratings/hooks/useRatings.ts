import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { ratingsApi } from '../api/ratingsApi'
import { ratingSchema, ratingToValues, valuesToRatingInput, type RatingValues } from '../schemas'
import type { OwnRating, RatingTarget } from '../types'

export const ratingKeys = {
  target: (target: RatingTarget) => ['ratings', target.kind, target.id] as const,
  list: (target: RatingTarget, page: number) => [...ratingKeys.target(target), 'list', page] as const,
  mine: (target: RatingTarget) => [...ratingKeys.target(target), 'mine'] as const,
}

export function useRatings(target: RatingTarget) {
  const [page, setPage] = useState(1)
  const query = useQuery({ queryKey: ratingKeys.list(target, page), queryFn: () => ratingsApi.list(target, page), placeholderData: keepPreviousData })

  return { query, goToPage: setPage }
}

export function useMyRating(target: RatingTarget) {
  return useQuery({ queryKey: ratingKeys.mine(target), queryFn: () => ratingsApi.mine(target) })
}

/** After a change, reload the ratings and the place or service, whose average and count changed too. */
function useRefreshRatings(target: RatingTarget) {
  const queryClient = useQueryClient()

  return async () => {
    await queryClient.invalidateQueries({ queryKey: ratingKeys.target(target) })
    await queryClient.invalidateQueries({ queryKey: [target.kind === 'place' ? 'places' : 'services', 'detail', target.id] })
  }
}

export function useMyRatingForm(target: RatingTarget, current: OwnRating | null) {
  const refresh = useRefreshRatings(target)
  const form = useForm<RatingValues>({ resolver: zodResolver(ratingSchema), values: ratingToValues(current) })
  const mutation = useMutation({ mutationFn: (values: RatingValues) => ratingsApi.save(target, valuesToRatingInput(values, current?.hidden_by_admin ?? false)), onSuccess: refresh })

  const submit = form.handleSubmit((values) => mutation.mutate(values, { onError: (error) => applyServerErrors(error, form.setError) }))

  return { form, submit, isPending: mutation.isPending }
}

export function useDeleteMyRating(target: RatingTarget) {
  const refresh = useRefreshRatings(target)

  return useMutation({ mutationFn: () => ratingsApi.remove(target), onSuccess: refresh })
}
