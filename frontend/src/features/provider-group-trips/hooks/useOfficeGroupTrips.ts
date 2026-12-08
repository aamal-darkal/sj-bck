import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useNavigate } from 'react-router'
import { isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import type { User } from '../../auth/types'
import { waitingStatuses, type Booking } from '../../bookings/types'
import { catalogApi } from '../../catalog/api/catalogApi'
import { catalogKeys } from '../../catalog/hooks/useCatalog'
import { groupTripKeys } from '../../group-trips/hooks/useGroupTrips'
import type { GroupTrip } from '../../group-trips/types'
import { officeGroupTripsApi } from '../api/officeGroupTripsApi'
import {
  emptyTrip,
  tripBookingDefaults,
  tripBookingSchema,
  tripSchema,
  tripToValues,
  valuesToTripBookingInput,
  valuesToTripInput,
  type TripBookingValues,
  type TripValues,
} from '../schemas'

const keys = {
  all: ['office-group-trips'] as const,
  list: ['office-group-trips', 'list'] as const,
  detail: (id: number) => ['office-group-trips', 'detail', id] as const,
  registrants: (id: number) => ['office-group-trips', 'registrants', id] as const,
  bookings: (id: number) => ['office-group-trips', 'bookings', id] as const,
}

/** How often the trip's bookings are refreshed while one is still waiting on its provider. */
const BOOKING_REFRESH_MS = 15_000

/** Whether the signed-in provider's category lets it publish group trips (used to show the menu entry). */
export function useOffersGroupTrips(user: User | null): boolean {
  const isApprovedProvider = user?.role === 'provider' && user.provider?.account_status === 'approved'
  const categories = useQuery({ queryKey: catalogKeys.categories, queryFn: catalogApi.categories, enabled: isApprovedProvider })

  if (!isApprovedProvider) {
    return false
  }

  return categories.data?.find((category) => category.id === user.provider?.main_category_id)?.offers_group_trips ?? false
}

export function useOfficeTrips() {
  return useQuery({ queryKey: keys.list, queryFn: officeGroupTripsApi.list })
}

export function useOfficeTrip(id: number) {
  return useQuery({ queryKey: keys.detail(id), queryFn: () => officeGroupTripsApi.get(id) })
}

export function useRegistrants(id: number) {
  return useQuery({ queryKey: keys.registrants(id), queryFn: () => officeGroupTripsApi.registrants(id) })
}

export function useTripBookings(id: number) {
  return useQuery({
    queryKey: keys.bookings(id),
    queryFn: () => officeGroupTripsApi.bookings(id),
    refetchInterval: (query) => (query.state.data?.some((booking) => waitingStatuses.includes(booking.status)) ? BOOKING_REFRESH_MS : false),
  })
}

function useRefreshTrips() {
  const queryClient = useQueryClient()

  return async () => {
    await queryClient.invalidateQueries({ queryKey: keys.all })
    await queryClient.invalidateQueries({ queryKey: groupTripKeys.all })
  }
}

export function useTripForm(trip: GroupTrip | null) {
  const navigate = useNavigate()
  const refresh = useRefreshTrips()
  const form = useForm<TripValues>({ resolver: zodResolver(tripSchema), defaultValues: trip ? tripToValues(trip) : emptyTrip })
  const mutation = useMutation({
    mutationFn: (values: TripValues) => {
      const input = valuesToTripInput(values)
      return trip ? officeGroupTripsApi.update(trip.id, input) : officeGroupTripsApi.create(input)
    },
    onSuccess: refresh,
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: (saved) => navigate(`/provider/group-trips/${saved.id}`),
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

/** Close or reopen registration, cancel with a reason, or delete a trip. */
export function useTripActions(trip: GroupTrip) {
  const navigate = useNavigate()
  const refresh = useRefreshTrips()
  const setStatus = useMutation({ mutationFn: (status: 'open' | 'closed') => officeGroupTripsApi.setStatus(trip.id, status), onSuccess: refresh })
  const cancel = useMutation({ mutationFn: (reason: string) => officeGroupTripsApi.cancel(trip.id, reason), onSuccess: refresh })
  const remove = useMutation({
    mutationFn: () => officeGroupTripsApi.remove(trip.id),
    onSuccess: async () => {
      await refresh()
      navigate('/provider/group-trips', { replace: true })
    },
  })

  return { setStatus, cancel, remove }
}

export function useBookableServices() {
  const [search, setSearch] = useState('')
  const query = useQuery({ queryKey: ['office-group-trips', 'bookable-services', search], queryFn: () => officeGroupTripsApi.bookableServices(search) })

  return { query, search, setSearch }
}

export function useTripBookingForm(trip: GroupTrip, onBooked: () => void) {
  const queryClient = useQueryClient()
  const form = useForm<TripBookingValues>({ resolver: zodResolver(tripBookingSchema), defaultValues: tripBookingDefaults(trip) })
  const mutation = useMutation({
    mutationFn: (values: TripBookingValues) => officeGroupTripsApi.book(trip.id, valuesToTripBookingInput(values)),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.bookings(trip.id) }),
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: onBooked,
      onError: (error) => {
        applyServerErrors(error, form.setError)
        const message = isApiError(error) ? error.fieldErrors.service_id : undefined

        if (message) {
          form.setError('root.server', { type: 'server', message })
        }
      },
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useCancelTripBooking(tripId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (booking: Booking) => officeGroupTripsApi.cancelBooking(tripId, booking.id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.bookings(tripId) }),
  })
}
