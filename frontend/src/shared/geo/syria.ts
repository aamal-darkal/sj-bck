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

/** Five decimals, as the browser location is rounded everywhere. */
export function roundPoint({ latitude, longitude }: GeoPoint): GeoPoint {
  return { latitude: Number(latitude.toFixed(5)), longitude: Number(longitude.toFixed(5)) }
}
