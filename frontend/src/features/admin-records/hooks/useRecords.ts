import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { api } from '../../../shared/api/client'
import type { Paginated } from '../../../shared/api/types'

/** A read-only admin list; its filters live in the URL, so the dashboard numbers can link to them. */
export function useRecords<T>(resource: 'bookings' | 'plans' | 'services' | 'group-trips') {
  const [page, setPage] = useState(1)
  const [searchParams, setSearchParams] = useSearchParams()
  const filters = Object.fromEntries(searchParams)

  const query = useQuery({
    queryKey: ['admin', 'records', resource, page, filters],
    queryFn: async () => (await api.get<Paginated<T>>(`/admin/${resource}`, { params: { ...filters, page } })).data,
    placeholderData: keepPreviousData,
  })

  return {
    query,
    filters,
    goToPage: setPage,
    filterBy: (key: string, value: string) => {
      setPage(1)
      setSearchParams((current) => {
        const next = new URLSearchParams(current)
        if (value) {
          next.set(key, value)
        } else {
          next.delete(key)
        }
        return next
      })
    },
  }
}
