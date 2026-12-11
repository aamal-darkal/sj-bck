import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { groupTripsApi } from '../api/groupTripsApi'
import { maxPersonsPerRegistration, type GroupTripFilters, type GroupTripRegistration } from '../types'

export const groupTripKeys = {
  all: ['group-trips'] as const,
  list: (filters: GroupTripFilters, page: number) => [...groupTripKeys.all, 'list', filters, page] as const,
  detail: (id: number) => [...groupTripKeys.all, 'detail', id] as const,
  registration: (id: number) => [...groupTripKeys.all, 'registration', id] as const,
  mine: ['group-trip-registrations'] as const,
}

const emptyFilters: GroupTripFilters = { status: '', search: '', from: '', to: '' }

export function useGroupTrips() {
  const [filters, setFilters] = useState<GroupTripFilters>(emptyFilters)
  const [page, setPage] = useState(1)
  const query = useQuery({
    queryKey: groupTripKeys.list(filters, page),
    queryFn: () => groupTripsApi.list(filters, page),
    placeholderData: keepPreviousData,
  })

  return {
    query,
    filters,
    applyFilters: (next: GroupTripFilters) => {
      setFilters(next)
      setPage(1)
    },
    goToPage: setPage,
  }
}

export function useGroupTrip(id: number) {
  return useQuery({ queryKey: groupTripKeys.detail(id), queryFn: () => groupTripsApi.get(id) })
}

export function useMyRegistration(tripId: number, enabled: boolean) {
  return useQuery({ queryKey: groupTripKeys.registration(tripId), queryFn: () => groupTripsApi.myRegistration(tripId), enabled })
}

export function useMyRegistrations() {
  return useQuery({ queryKey: groupTripKeys.mine, queryFn: groupTripsApi.myRegistrations })
}

const personsSchema = z.object({
  persons: z
    .string()
    .regex(/^\d+$/, 'أدخل عدد الأشخاص.')
    .refine((value) => Number(value) >= 1 && Number(value) <= maxPersonsPerRegistration, `عدد الأشخاص من 1 إلى ${maxPersonsPerRegistration}.`),
})

type PersonsValues = z.infer<typeof personsSchema>

function useRefreshAfterChange(tripId: number) {
  const queryClient = useQueryClient()

  return async () => {
    await queryClient.invalidateQueries({ queryKey: groupTripKeys.all })
    await queryClient.invalidateQueries({ queryKey: groupTripKeys.mine })
    await queryClient.invalidateQueries({ queryKey: groupTripKeys.registration(tripId) })
  }
}

export function useRegistrationForm(tripId: number, registration: GroupTripRegistration | null | undefined) {
  const refresh = useRefreshAfterChange(tripId)
  const form = useForm<PersonsValues>({ resolver: zodResolver(personsSchema), values: { persons: String(registration?.persons ?? 1) } })
  const save = useMutation({ mutationFn: (values: PersonsValues) => groupTripsApi.register(tripId, Number(values.persons)), onSuccess: refresh })
  const cancel = useMutation({ mutationFn: () => groupTripsApi.cancel(tripId), onSuccess: refresh })

  const submit = form.handleSubmit((values) => save.mutate(values, { onError: (error) => applyServerErrors(error, form.setError) }))

  return { form, submit, isSaving: save.isPending, cancel }
}
