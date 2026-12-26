import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { useForm, type Resolver } from 'react-hook-form'
import { useNavigate } from 'react-router'
import { isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { answerDefaults, type BookingField } from '../../../shared/forms/bookingFields'
import type { User } from '../../auth/types'
import { waitingStatuses, type Booking } from '../../bookings/types'
import { catalogApi } from '../../catalog/api/catalogApi'
import { catalogKeys } from '../../catalog/hooks/useCatalog'
import { groupTripKeys } from '../../group-trips/hooks/useGroupTrips'
import type { GroupTrip } from '../../group-trips/types'
import { officeGroupTripsApi } from '../api/officeGroupTripsApi'
import type { BookableService } from '../types'
import {
  emptyTrip,
  buildTripBookingSchema,
  tripBookingDefaults,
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

/** Photo changes; several files go up one after the other, and what was uploaded stays when one fails. */
export function useTripImages(tripId: number) {
  const refresh = useRefreshTrips()
  const add = useMutation({
    mutationFn: async (files: File[]) => {
      for (const file of files) {
        await officeGroupTripsApi.addImage(tripId, file)
      }
    },
    onSettled: refresh,
  })
  const remove = useMutation({ mutationFn: (imageId: number) => officeGroupTripsApi.removeImage(tripId, imageId), onSuccess: refresh })
  const reorder = useMutation({ mutationFn: (imageIds: number[]) => officeGroupTripsApi.reorderImages(tripId, imageIds), onSuccess: refresh })

  return { add, remove, reorder }
}

export function useBookableServices() {
  const [search, setSearch] = useState('')
  const query = useQuery({ queryKey: ['office-group-trips', 'bookable-services', search], queryFn: () => officeGroupTripsApi.bookableServices(search) })

  return { query, search, setSearch }
}

/**
 * The office's booking form. The fields the chosen service's provider asks for come from the service list, so the
 * rules and the sent answers follow the selected service.
 */
export function useTripBookingForm(trip: GroupTrip, services: BookableService[], onBooked: () => void) {
  const queryClient = useQueryClient()
  const fieldsRef = useRef<BookingField[]>([])
  const form = useForm<TripBookingValues>({
    resolver: (values, context, options) =>
      (zodResolver(buildTripBookingSchema(fieldsRef.current)) as unknown as Resolver<TripBookingValues>)(values, context, options),
    defaultValues: tripBookingDefaults(trip),
  })
  const serviceId = form.watch('service_id')
  const fields = services.find((service) => String(service.id) === serviceId)?.booking_fields ?? []
  const fieldsKey = JSON.stringify(fields)

  useEffect(() => {
    fieldsRef.current = fields
    form.setValue('answers', answerDefaults(fields))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [serviceId, fieldsKey])

  const mutation = useMutation({
    mutationFn: (values: TripBookingValues) => officeGroupTripsApi.book(trip.id, valuesToTripBookingInput(values, fieldsRef.current)),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.bookings(trip.id) }),
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: onBooked,
      onError: (error) => {
        applyServerErrors(error, form.setError)
        const message = isApiError(error) ? (error.fieldErrors.service_id ?? error.fieldErrors.answers) : undefined

        if (message) {
          form.setError('root.server', { type: 'server', message })
        }
      },
    }),
  )

  return { form, submit, isPending: mutation.isPending, fields }
}

export function useCancelTripBooking(tripId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (booking: Booking) => officeGroupTripsApi.cancelBooking(tripId, booking.id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: keys.bookings(tripId) }),
  })
}
