import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { placesApi } from '../api/placesApi'
import type { PlaceFilters } from '../types'

export const placeKeys = {
  list: (filters: PlaceFilters) => ['places', 'list', filters] as const,
  detail: (id: number) => ['places', 'detail', id] as const,
  governorates: ['places', 'governorates'] as const,
}

const initialFilters: PlaceFilters = {
  page: 1,
  governorate_id: '',
  interest_id: '',
  search: '',
  outdoor: '',
  free: false,
  near: null,
  radius_km: 25,
}

/** The place list with its filters; changing a filter goes back to the first page. */
export function usePlaces() {
  const [filters, setFilters] = useState<PlaceFilters>(initialFilters)
  const query = useQuery({ queryKey: placeKeys.list(filters), queryFn: () => placesApi.list(filters), placeholderData: keepPreviousData })

  return {
    query,
    filters,
    applyFilters: (changes: Partial<Omit<PlaceFilters, 'page'>>) => setFilters((current) => ({ ...current, ...changes, page: 1 })),
    goToPage: (page: number) => setFilters((current) => ({ ...current, page })),
  }
}

/** The best rated places; the list comes sorted by rating and is shared with the places page's first load. */
export function useTopPlaces(count: number) {
  return useQuery({
    queryKey: placeKeys.list(initialFilters),
    queryFn: () => placesApi.list(initialFilters),
    select: (places) => places.data.slice(0, count),
  })
}

export function usePlace(id: number, enabled = true) {
  return useQuery({ queryKey: placeKeys.detail(id), queryFn: () => placesApi.get(id), enabled })
}

export function useGovernorates() {
  return useQuery({ queryKey: placeKeys.governorates, queryFn: placesApi.governorates, staleTime: Infinity })
}

/** Asks the browser for the user's position only when they press "near me". */
export function useNearMe(onLocated: (point: { latitude: number; longitude: number }) => void) {
  const [isLocating, setIsLocating] = useState(false)
  const [problem, setProblem] = useState<string | null>(null)

  const locate = () => {
    if (!('geolocation' in navigator)) {
      setProblem('المتصفح لا يدعم تحديد الموقع.')
      return
    }

    setIsLocating(true)
    setProblem(null)
    navigator.geolocation.getCurrentPosition(
      ({ coords }) => {
        setIsLocating(false)
        onLocated({ latitude: Number(coords.latitude.toFixed(5)), longitude: Number(coords.longitude.toFixed(5)) })
      },
      () => {
        setIsLocating(false)
        setProblem('تعذّر تحديد موقعك. تأكد من السماح للمتصفح بالوصول إلى الموقع.')
      },
      { timeout: 10_000 },
    )
  }

  return { locate, isLocating, problem }
}
