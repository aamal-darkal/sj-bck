import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { isInsideSyria, outsideSyriaMessage, type GeoPoint } from '../../../shared/geo/syria'
import { plansApi } from '../../plans/api/plansApi'
import { planKeys } from '../../plans/hooks/usePlans'
import { routeApi } from '../api/routeApi'
import { routeStartOf, type RouteStart } from '../routeStart'
import type { MapPoint } from '../types'
import { useNearMe } from './useNearMe'

/** The route to a chosen point: the start comes from a plan (its start point or first located item) or from "my location". */
export function useRouting() {
  const [target, setTarget] = useState<MapPoint | null>(null)
  const [planId, setPlanId] = useState('')
  const [mine, setMine] = useState<GeoPoint | null>(null)
  const [outside, setOutside] = useState(false)
  const isOpen = target !== null

  const plans = useQuery({ queryKey: planKeys.list(1), queryFn: () => plansApi.list(1), enabled: isOpen })
  const plan = useQuery({ queryKey: planKeys.detail(Number(planId)), queryFn: () => plansApi.get(Number(planId)), enabled: isOpen && planId !== '' && mine === null })

  const nearMe = useNearMe()

  const startFrom = (point: GeoPoint) => {
    setOutside(!isInsideSyria(point))

    if (isInsideSyria(point)) {
      setMine(point)
      setPlanId('')
    }
  }

  const start: RouteStart | null = mine ? { point: mine, label: 'موقعي' } : plan.data ? routeStartOf(plan.data) : null
  const destination: GeoPoint | null = target ? { latitude: target.latitude, longitude: target.longitude } : null
  const route = useQuery({
    queryKey: ['map', 'route', start?.point, destination],
    queryFn: () => routeApi.between(start!.point, destination!),
    enabled: start !== null && destination !== null,
    retry: false,
    staleTime: 5 * 60_000,
  })

  return {
    target,
    open: (point: MapPoint) => setTarget(point),
    close: () => {
      setTarget(null)
      setPlanId('')
      setMine(null)
      setOutside(false)
    },
    plans: plans.data?.data ?? [],
    plansQuery: plans,
    planId,
    choosePlan: (id: string) => {
      setPlanId(id)
      setMine(null)
    },
    planQuery: plan,
    start,
    needsStart: !mine && plan.isSuccess && start === null,
    route,
    line: route.data ? route.data.geometry.coordinates.map(([longitude, latitude]): [number, number] => [latitude, longitude]) : null,
    locate: () => nearMe.locate(startFrom),
    isLocating: nearMe.isLocating,
    locationProblem: outside ? outsideSyriaMessage : nearMe.problem,
  }
}
