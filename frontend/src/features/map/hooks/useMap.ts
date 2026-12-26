import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { isInsideSyria, outsideSyriaMessage, type GeoPoint } from '../../../shared/geo/syria'
import { usePlace } from '../../places/hooks/usePlaces'
import { mapApi } from '../api/mapApi'
import { pointKey, type MapBounds, type MapFilters, type MapPoint } from '../types'
import { useNearMe } from './useNearMe'

export const initialMapFilters: MapFilters = {
  nearby: false,
  radius_km: 10,
  type: 'both',
  search: '',
  interest_id: '',
  governorate_id: '',
  outdoor: '',
  free: false,
  category_id: '',
  sub_category_id: '',
  bookable: false,
}

/** Filters of one kind are cleared when that kind is not shown, so they never hide the other kind by surprise. */
export function normalizeFilters(filters: MapFilters): MapFilters {
  return {
    ...filters,
    ...(filters.type !== 'places' ? { outdoor: '' as const, free: false } : {}),
    ...(filters.type === 'places' ? { category_id: '', sub_category_id: '' } : {}),
    ...(filters.type !== 'services' ? { bookable: false } : {}),
  }
}

/** Rounded so that a tiny pan does not ask the server again. */
function roundBounds(bounds: MapBounds): MapBounds {
  const round = (value: number) => Number(value.toFixed(3))
  return { south: round(bounds.south), west: round(bounds.west), north: round(bounds.north), east: round(bounds.east) }
}

/** A zoom that keeps the whole circle in view, also on a phone. */
function zoomForRadius(radiusKm: number): number {
  return Math.floor(Math.log2(18000 / radiusKm))
}

export function useMapPoints(filters: MapFilters, bounds: MapBounds | null, near: GeoPoint | null) {
  return useQuery({
    queryKey: ['map', 'points', filters, bounds, near],
    queryFn: () => mapApi.points(filters, bounds!, near),
    enabled: bounds !== null,
    placeholderData: keepPreviousData,
  })
}

/** Moves the map to a point; without a zoom the current zoom is kept. */
export type MapFocus = GeoPoint & { zoom?: number }

/** The map page state: filters, the visible area, the selected point and the "my location" button. `placeId` opens the map on that place. */
export function useMapExplorer(placeId: number | null = null) {
  const [filters, setFilters] = useState<MapFilters>(initialMapFilters)
  const [near, setNear] = useState<GeoPoint | null>(null)
  const [bounds, setBounds] = useState<MapBounds | null>(null)
  const [selectedKey, setSelectedKey] = useState<string | null>(null)
  const [focus, setFocus] = useState<MapFocus | null>(null)
  const [outside, setOutside] = useState(false)
  const [openedPlaceId, setOpenedPlaceId] = useState<number | null>(null)
  const place = usePlace(placeId ?? 0, placeId !== null)
  const query = useMapPoints(filters, bounds, near)

  if (place.data && openedPlaceId !== place.data.id) {
    setOpenedPlaceId(place.data.id)
    setFocus({ latitude: Number(place.data.latitude), longitude: Number(place.data.longitude), zoom: 15 })
    setSelectedKey(pointKey({ type: 'place', id: place.data.id }))
  }
  const points: MapPoint[] = query.data?.data ?? []

  const nearMe = useNearMe()

  /** Asks for the user's position and hands it over only when it is inside Syria. */
  const locateInSyria = (onLocated: (point: GeoPoint) => void) => {
    setOutside(false)
    nearMe.locate((point) => (isInsideSyria(point) ? onLocated(point) : setOutside(true)))
  }

  /** Nearby filters wait for the user's position; the others apply at once. */
  const applyFilters = (changes: MapFilters) => {
    const next = normalizeFilters(changes)

    if (next.nearby) {
      locateInSyria((point) => {
        setFilters(next)
        setNear(point)
        setFocus({ ...point, zoom: zoomForRadius(next.radius_km) })
      })
      return
    }

    setOutside(false)
    nearMe.clearProblem()
    setFilters(next)
    setNear(null)
  }

  return {
    query,
    points,
    truncated: query.data?.meta.truncated ?? false,
    filters,
    applyFilters,
    setBounds: (next: MapBounds) => setBounds(roundBounds(next)),
    selected: points.find((point) => pointKey(point) === selectedKey) ?? null,
    select: (point: MapPoint | null) => {
      setSelectedKey(point ? pointKey(point) : null)
      if (point) {
        setFocus({ latitude: point.latitude, longitude: point.longitude })
      }
    },
    selectOnMap: (key: string) => setSelectedKey(key),
    focus,
    locate: () => locateInSyria((point) => setFocus({ ...point, zoom: 13 })),
    isLocating: nearMe.isLocating,
    locationProblem: outside ? outsideSyriaMessage : nearMe.problem,
  }
}
