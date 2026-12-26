import { useQuery } from '@tanstack/react-query'
import { placesApi } from '../api/placesApi'
import type { PlaceFilters } from '../types'

export const placeKeys = {
  list: (filters: PlaceFilters) => ['places', 'list', filters] as const,
  detail: (id: number) => ['places', 'detail', id] as const,
  governorates: ['places', 'governorates'] as const,
}

export const initialPlaceFilters: PlaceFilters = {
  page: 1,
  governorate_id: '',
  interest_id: '',
  search: '',
  outdoor: '',
  free: false,
}

/** The best rated places; the list comes sorted by rating and is shared with the places page's first load. */
export function useTopPlaces(count: number) {
  return useQuery({
    queryKey: placeKeys.list(initialPlaceFilters),
    queryFn: () => placesApi.list(initialPlaceFilters),
    select: (places) => places.data.slice(0, count),
  })
}

export function usePlace(id: number, enabled = true) {
  return useQuery({ queryKey: placeKeys.detail(id), queryFn: () => placesApi.get(id), enabled })
}

export function useGovernorates() {
  return useQuery({ queryKey: placeKeys.governorates, queryFn: placesApi.governorates, staleTime: Infinity })
}
