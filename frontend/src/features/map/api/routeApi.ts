import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { GeoPoint } from '../../../shared/geo/syria'
import type { RouteResult } from '../types'

const asParam = (point: GeoPoint) => `${point.latitude},${point.longitude}`

export const routeApi = {
  async between(from: GeoPoint, to: GeoPoint): Promise<RouteResult> {
    const { data } = await api.get<Resource<RouteResult>>('/route', { params: { from: asParam(from), to: asParam(to) } })
    return data.data
  },
}
