import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import type { TripType } from '../../catalog/types'
import { providersApi } from '../../providers/api/providersApi'
import { providerKeys } from '../../providers/hooks/useProviders'
import type { ProviderCardData } from '../../providers/types'
import { placesApi } from '../api/placesApi'
import type { ExploreFilters, Place } from '../types'
import { initialPlaceFilters, placeKeys } from './usePlaces'

export type ExploreItem = { kind: 'place'; place: Place } | { kind: 'provider'; provider: ProviderCardData }

const tripTypes: TripType[] = ['tourism', 'medical', 'educational']

type KindFilters = Omit<ExploreFilters, 'page' | 'search' | 'interest_id'>

/**
 * Which kinds the filters leave. Places belong to tourism trips. Only services have a category and only places are
 * indoor, outdoor or free, so choosing one of these leaves only its own kind. A group of boxes with none ticked does not filter.
 */
export function shownKinds(filters: KindFilters) {
  const anyKind = !filters.show_places && !filters.show_services
  const allowPlaces = filters.tourism || (!filters.medical && !filters.educational)
  const places = (filters.show_places || anyKind) && allowPlaces
  const services = filters.show_services || anyKind
  const onlyPlaces = places && !filters.category_id && Boolean(filters.outdoor || filters.free)

  return { allowPlaces, places: places && !(services && filters.category_id), services: services && !onlyPlaces }
}

/** A place, then a provider, and so on, so that both kinds show from the top; each list comes best rated first. */
function alternate(places: Place[], providers: ProviderCardData[]): ExploreItem[] {
  return Array.from({ length: Math.max(places.length, providers.length) }, (_, index) => [
    ...places.slice(index, index + 1).map((place) => ({ kind: 'place' as const, place })),
    ...providers.slice(index, index + 1).map((provider) => ({ kind: 'provider' as const, provider })),
  ]).flat()
}

/** Tourism alone at first; the visitor adds the other trip types. */
const initialExploreFilters: ExploreFilters = {
  ...initialPlaceFilters,
  show_places: true,
  show_services: true,
  tourism: true,
  medical: false,
  educational: false,
  category_id: '',
  sub_category_id: '',
}

/** Places and the providers of services, with shared filters. Each kind keeps its own pages; one page shows both. */
export function useExplore() {
  const [filters, setFilters] = useState<ExploreFilters>(initialExploreFilters)
  const { page, search, interest_id, governorate_id, outdoor, free, category_id, sub_category_id } = filters
  const placeFilters = { page, search, interest_id, governorate_id, outdoor, free }
  const providerFilters = { page, search, interest_id, governorate_id, category_id, sub_category_id, trip_types: tripTypes.filter((type) => filters[type]) }
  const shown = shownKinds(filters)

  const places = useQuery({
    queryKey: placeKeys.list(placeFilters),
    queryFn: () => placesApi.list(placeFilters),
    placeholderData: keepPreviousData,
    enabled: shown.places,
  })
  const providers = useQuery({
    queryKey: providerKeys.list(providerFilters),
    queryFn: () => providersApi.list(providerFilters),
    placeholderData: keepPreviousData,
    enabled: shown.services,
  })
  const active = [...(shown.places ? [places] : []), ...(shown.services ? [providers] : [])]

  const items = alternate(shown.places ? (places.data?.data ?? []) : [], shown.services ? (providers.data?.data ?? []) : [])

  return {
    items,
    isPending: active.some((query) => query.isPending),
    error: active.find((query) => query.error)?.error ?? null,
    page,
    lastPage: Math.max(1, ...active.map((query) => query.data?.meta.last_page ?? 1)),
    filters,
    applyFilters: (changes: Omit<ExploreFilters, 'page'>) => {
      const kinds = shownKinds(changes)

      setFilters({
        ...changes,
        ...(kinds.places ? {} : { outdoor: '' as const, free: false }),
        ...(kinds.services ? {} : { category_id: '', sub_category_id: '' }),
        page: 1,
      })
    },
    goToPage: (page: number) => setFilters((current) => ({ ...current, page })),
  }
}
