import { useState } from 'react'
import type { GeoPoint } from '../../../shared/geo/syria'

/** Asks the browser for the user's position only when they ask for it. */
export function useNearMe() {
  const [isLocating, setIsLocating] = useState(false)
  const [problem, setProblem] = useState<string | null>(null)

  const locate = (onLocated: (point: GeoPoint) => void) => {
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

  return { locate, isLocating, problem, clearProblem: () => setProblem(null) }
}
