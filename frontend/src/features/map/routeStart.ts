import type { GeoPoint } from '../../shared/geo/syria'
import type { Plan } from '../plans/types'

export type RouteStart = { point: GeoPoint; label: string }

/** A plan's start point, or else its first item with coordinates in day and time order. */
export function routeStartOf(plan: Plan): RouteStart | null {
  if (plan.start_latitude !== null && plan.start_longitude !== null) {
    return { point: { latitude: Number(plan.start_latitude), longitude: Number(plan.start_longitude) }, label: 'نقطة بداية الخطة' }
  }

  const ordered = [...(plan.items ?? [])].sort((a, b) => a.day_no - b.day_no || a.start_time.localeCompare(b.start_time))

  for (const item of ordered) {
    const located = item.place ?? item.service
    const latitude = located?.latitude
    const longitude = located?.longitude

    if (located && latitude != null && longitude != null) {
      return { point: { latitude: Number(latitude), longitude: Number(longitude) }, label: `أول عنصر في الخطة: ${located.name}` }
    }
  }

  return null
}
