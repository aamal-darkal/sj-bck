import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import type { BookingStatus } from '../../bookings/types'
import { providerBookingsApi } from '../api/providerBookingsApi'

export function useProviderBookings() {
  const [page, setPage] = useState(1)
  const [status, setStatus] = useState<BookingStatus | ''>('')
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
      setStatus(value)
      setPage(1)
    },
  }
}

export function useProviderBooking(id: number) {
  return useQuery({ queryKey: ['provider-bookings', 'detail', id], queryFn: () => providerBookingsApi.get(id) })
}
