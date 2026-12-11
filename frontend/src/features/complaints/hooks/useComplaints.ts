import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { complaintsApi } from '../api/complaintsApi'
import { complaintSchema, valuesToComplaintInput, type ComplaintValues } from '../schemas'
import type { Complaint, ComplaintTarget } from '../types'

export const complaintKeys = {
  all: ['complaints'] as const,
  list: (page: number) => [...complaintKeys.all, 'list', page] as const,
}

export function useComplaints() {
  const [page, setPage] = useState(1)
  const query = useQuery({ queryKey: complaintKeys.list(page), queryFn: () => complaintsApi.list(page), placeholderData: keepPreviousData })

  return { query, goToPage: setPage }
}

export function useComplaintForm(target: ComplaintTarget, onFiled: (complaint: Complaint) => void) {
  const queryClient = useQueryClient()
  const form = useForm<ComplaintValues>({ resolver: zodResolver(complaintSchema), defaultValues: { reason_id: '', text: '' } })
  const mutation = useMutation({
    mutationFn: (values: ComplaintValues) => complaintsApi.create(valuesToComplaintInput(target, values)),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: complaintKeys.all }),
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: (complaint) => {
        form.reset()
        onFiled(complaint)
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}
