import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useSearchParams } from 'react-router'
import { adminBookingsApi } from '../api/adminBookingsApi'
import { attentionKindLabels, type AttentionFilters, type AttentionKind } from '../types'

/** The follow-up list; the filters live in the URL so the dashboard and provider names can link to them. */
export function useAttentionBookings() {
  const [page, setPage] = useState(1)
  const [searchParams, setSearchParams] = useSearchParams()
  const kind = searchParams.get('kind') ?? ''
  const filters: AttentionFilters = {
    kind: kind in attentionKindLabels ? (kind as AttentionKind) : '',
    providerId: searchParams.get('provider_id') ? Number(searchParams.get('provider_id')) : null,
  }

  const query = useQuery({
    queryKey: ['admin', 'bookings', 'attention', page, filters],
    queryFn: () => adminBookingsApi.attention(page, filters),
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
    filterByKind: (value: AttentionKind | '') => updateFilters({ kind: value }),
    filterByProvider: (id: number, name: string | null) => updateFilters({ provider_id: String(id), provider_name: name }),
    clearProvider: () => updateFilters({ provider_id: null, provider_name: null }),
  }
}
