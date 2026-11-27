import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import type { AccountStatus } from '../../auth/types'
import { adminProvidersApi, type ReviewInput } from '../api/adminProvidersApi'

const providersKey = ['admin', 'providers'] as const

/** Providers by review status, pending first by default. */
export function useAdminProviders() {
  const [status, setStatus] = useState<AccountStatus>('pending')
  const [page, setPage] = useState(1)

  const query = useQuery({
    queryKey: [...providersKey, status, page],
    queryFn: () => adminProvidersApi.list(status, page),
    placeholderData: keepPreviousData,
  })

  return {
    query,
    status,
    changeStatus: (next: AccountStatus) => {
      setStatus(next)
      setPage(1)
    },
    goToPage: setPage,
  }
}

function useReviewMutation(providerId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (input: ReviewInput) => adminProvidersApi.review(providerId, input),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: providersKey }),
  })
}

export function useApproveProvider(providerId: number) {
  const mutation = useReviewMutation(providerId)

  return { approve: () => mutation.mutate({ account_status: 'approved' }), ...mutation }
}

const rejectSchema = z.object({
  review_note: z.string().trim().min(1, 'يرجى كتابة سبب الرفض.').max(1000, 'يجب ألا تتجاوز الملاحظة 1000 حرف.'),
})

type RejectValues = z.infer<typeof rejectSchema>

/** Rejection always carries a note that the provider will see. */
export function useRejectProviderForm(providerId: number) {
  const form = useForm<RejectValues>({ resolver: zodResolver(rejectSchema), defaultValues: { review_note: '' } })
  const mutation = useReviewMutation(providerId)

  const submit = form.handleSubmit((values) =>
    mutation.mutate(
      { account_status: 'rejected', review_note: values.review_note },
      { onError: (error) => applyServerErrors(error, form.setError) },
    ),
  )

  return { form, submit, isPending: mutation.isPending }
}
