import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { bookingStatusLabels, type BookingStatus } from '../../bookings/types'
import { providerBookingsApi } from '../api/providerBookingsApi'

/** The provider's bookings; the status filter lives in the URL so the dashboard counts can link to it. */
export function useProviderBookings() {
  const [page, setPage] = useState(1)
  const [searchParams, setSearchParams] = useSearchParams()
  const requested = searchParams.get('status') ?? ''
  const status: BookingStatus | '' = requested in bookingStatusLabels ? (requested as BookingStatus) : ''
  const query = useQuery({
    queryKey: ['provider-bookings', 'list', page, status],
    queryFn: () => providerBookingsApi.list(page, status),
    placeholderData: keepPreviousData,
  })

  return {
    query,
    status,
    goToPage: setPage,
    filterByStatus: (value: BookingStatus | '') => {
      setPage(1)
      setSearchParams(value ? { status: value } : {})
    },
  }
}

/** The newest bookings, shared with the first page of the unfiltered list. */
export function useLatestProviderBookings(count: number) {
  return useQuery({
    queryKey: ['provider-bookings', 'list', 1, ''],
    queryFn: () => providerBookingsApi.list(1, ''),
    select: (bookings) => bookings.data.slice(0, count),
  })
}

export function useProviderBooking(id: number) {
  return useQuery({ queryKey: ['provider-bookings', 'detail', id], queryFn: () => providerBookingsApi.get(id) })
}

export function useProviderBookingSummary() {
  return useQuery({ queryKey: ['provider-bookings', 'summary'], queryFn: providerBookingsApi.summary })
}
