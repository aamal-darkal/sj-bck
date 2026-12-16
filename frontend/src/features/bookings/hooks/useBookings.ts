import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useMemo, useState } from 'react'
import { useForm, type Resolver } from 'react-hook-form'
import { isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { bookingsApi } from '../api/bookingsApi'
import { buildBookingSchema, draftToValues, valuesToBookingInput, type BookingValues } from '../schemas'
import { waitingStatuses, type Booking, type BookingDraft } from '../types'

export const bookingKeys = {
  all: ['bookings'] as const,
  list: (page: number) => [...bookingKeys.all, 'list', page] as const,
  detail: (id: number) => [...bookingKeys.all, 'detail', id] as const,
}

/** How often a booking that is still waiting on its provider is refreshed. */
export const BOOKING_REFRESH_MS = 15_000

export function useBookings() {
  const [page, setPage] = useState(1)
  const query = useQuery({ queryKey: bookingKeys.list(page), queryFn: () => bookingsApi.list(page), placeholderData: keepPreviousData })

  return { query, goToPage: setPage }
}

export function useBooking(id: number) {
  return useQuery({
    queryKey: bookingKeys.detail(id),
    queryFn: () => bookingsApi.get(id),
    refetchInterval: (query) => (query.state.data && waitingStatuses.includes(query.state.data.status) ? BOOKING_REFRESH_MS : false),
  })
}

function useStoreBooking() {
  const queryClient = useQueryClient()

  return async (booking: Booking) => {
    queryClient.setQueryData(bookingKeys.detail(booking.id), booking)
    await queryClient.invalidateQueries({ queryKey: [...bookingKeys.all, 'list'] })
    await queryClient.invalidateQueries({ queryKey: ['plans'] })
  }
}

export function useBookingForm(draft: BookingDraft, onBooked: (booking: Booking) => void) {
  const store = useStoreBooking()
  const schema = useMemo(() => buildBookingSchema(draft.fields), [draft.fields])
  const form = useForm<BookingValues>({ resolver: zodResolver(schema) as unknown as Resolver<BookingValues>, defaultValues: draftToValues(draft) })
  const mutation = useMutation({ mutationFn: (values: BookingValues) => bookingsApi.create(valuesToBookingInput(draft, values)), onSuccess: store })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: onBooked,
      onError: (error) => {
        applyServerErrors(error, form.setError)
        const notOnTheForm = isApiError(error) ? (error.fieldErrors.service_id ?? error.fieldErrors.plan_item_id ?? error.fieldErrors.plan_id ?? error.fieldErrors.create_plan ?? error.fieldErrors.answers) : undefined

        if (notOnTheForm) {
          form.setError('root.server', { type: 'server', message: notOnTheForm })
        }
      },
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useCancelBooking() {
  const store = useStoreBooking()

  return useMutation({ mutationFn: (booking: Booking) => bookingsApi.cancel(booking.id), onSuccess: store })
}
