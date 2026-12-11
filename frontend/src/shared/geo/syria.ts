export type GeoPoint = { latitude: number; longitude: number }

/** Same bounds as the backend WithinSyria rule. */
export const syriaBounds = { latitude: [32, 37.5], longitude: [35.5, 42.5] } as const

export const outsideSyriaMessage = 'هذا الموقع خارج سوريا.'

export function isInsideSyria({ latitude, longitude }: GeoPoint): boolean {
  return (
    latitude >= syriaBounds.latitude[0] &&
    latitude <= syriaBounds.latitude[1] &&
    longitude >= syriaBounds.longitude[0] &&
    longitude <= syriaBounds.longitude[1]
  )
}

/** A point kept as two form strings, or null when either is empty. */
export function pointFromStrings(latitude: string, longitude: string): GeoPoint | null {
  return latitude === '' || longitude === '' ? null : { latitude: Number(latitude), longitude: Number(longitude) }
}

export function pointToStrings(point: GeoPoint | null): { latitude: string; longitude: string } {
  return { latitude: point ? String(point.latitude) : '', longitude: point ? String(point.longitude) : '' }
}

/** Five decimals, as the browser location is rounded everywhere. */
export function roundPoint({ latitude, longitude }: GeoPoint): GeoPoint {
  return { latitude: Number(latitude.toFixed(5)), longitude: Number(longitude.toFixed(5)) }
}
