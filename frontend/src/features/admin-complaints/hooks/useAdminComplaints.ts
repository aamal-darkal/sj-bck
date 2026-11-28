import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useSearchParams } from 'react-router'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import type { ComplaintStatus } from '../../complaints/types'
import { adminComplaintsApi } from '../api/adminComplaintsApi'
import { closeComplaintSchema, valuesToCloseInput, type CloseComplaintValues } from '../schemas'
import type { AdminComplaint, ComplaintFilters } from '../types'

const complaintsKey = ['admin', 'complaints'] as const

/** The complaints list; the filters live in the URL so a provider's complaints can be linked to. */
export function useAdminComplaints() {
  const [page, setPage] = useState(1)
  const [searchParams, setSearchParams] = useSearchParams()
  const filters: ComplaintFilters = {
    status: (searchParams.get('status') ?? '') as ComplaintStatus | '',
    providerId: searchParams.get('provider_id') ? Number(searchParams.get('provider_id')) : null,
  }

  const query = useQuery({
    queryKey: [...complaintsKey, 'list', page, filters],
    queryFn: () => adminComplaintsApi.list(page, filters),
    placeholderData: keepPreviousData,
  })

  const updateFilters = (changes: Record<string, string | null>) => {
    setPage(1)
    setSearchParams((current) => {
      const next = new URLSearchParams(current)

      for (const [key, value] of Object.entries(changes)) {
        if (value) {
          next.set(key, value)
        } else {
          next.delete(key)
        }
      }

      return next
    })
  }

  return {
    query,
    filters,
    providerName: searchParams.get('provider_name'),
    goToPage: setPage,
    filterByStatus: (status: ComplaintStatus | '') => updateFilters({ status }),
    clearProvider: () => updateFilters({ provider_id: null, provider_name: null }),
  }
}

export function useAdminComplaint(id: number) {
  return useQuery({ queryKey: [...complaintsKey, 'detail', id], queryFn: () => adminComplaintsApi.get(id) })
}

export function useCloseComplaintForm(complaint: AdminComplaint) {
  const queryClient = useQueryClient()
  const form = useForm<CloseComplaintValues>({
    resolver: zodResolver(closeComplaintSchema),
    defaultValues: { status: '', admin_note: '' },
  })
  const mutation = useMutation({
    mutationFn: (values: CloseComplaintValues) => adminComplaintsApi.close(complaint.id, valuesToCloseInput(values)),
    onSuccess: (closed) => {
      queryClient.setQueryData([...complaintsKey, 'detail', closed.id], closed)
      return queryClient.invalidateQueries({ queryKey: [...complaintsKey, 'list'] })
    },
  })

  const submit = form.handleSubmit((values) => mutation.mutate(values, { onError: (error) => applyServerErrors(error, form.setError) }))

  return { form, submit, isPending: mutation.isPending }
}
