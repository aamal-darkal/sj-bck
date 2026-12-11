import { useState } from 'react'
import { isInsideSyria, outsideSyriaMessage, roundPoint, type GeoPoint } from '../../../shared/geo/syria'
import { useNearMe } from '../../places/hooks/usePlaces'
import type { PlaceSearcher, PlaceSearchResult } from '../types'

const searchMessages = {
  none: 'لم يُعثر على نتائج. اضغط على الخريطة لتحديد الموقع.',
  busy: 'خدمة البحث مشغولة الآن. أعد المحاولة بعد لحظة أو اضغط على الخريطة.',
  unavailable: 'البحث غير متاح الآن. اضغط على الخريطة لتحديد الموقع.',
}

/** The state of one picking session: the chosen point, taps, "my location" and the optional name search. */
export function usePointPicker(initial: GeoPoint | null, search?: PlaceSearcher) {
  const [draft, setDraft] = useState<GeoPoint | null>(initial)
  const [focus, setFocus] = useState<(GeoPoint & { zoom: number }) | null>(null)
  const [message, setMessage] = useState<string | null>(null)
  const [query, setQuery] = useState('')
  const [results, setResults] = useState<PlaceSearchResult[]>([])
  const [isSearching, setIsSearching] = useState(false)

  const choose = (point: GeoPoint, zoom?: number) => {
    if (!isInsideSyria(point)) {
      setMessage(outsideSyriaMessage)
      return false
    }

    setMessage(null)
    setDraft(roundPoint(point))
    if (zoom) {
      setFocus({ ...roundPoint(point), zoom })
    }
    return true
  }

  const nearMe = useNearMe((point) => choose(point, 15))

  const runSearch = async () => {
    const text = query.trim()

    if (!search || text.length < 2 || isSearching) {
      return
    }

    setIsSearching(true)
    setMessage(null)
    setResults([])

    try {
      const found = await search(text)
      setResults(found.results)
      setMessage(found.results.length === 0 ? searchMessages[found.status === 'ok' ? 'none' : found.status] : null)
    } catch {
      setMessage(searchMessages.unavailable)
    } finally {
      setIsSearching(false)
    }
  }

  return {
    draft,
    focus,
    message: message ?? nearMe.problem,
    tap: (point: GeoPoint) => choose(point),
    query,
    setQuery,
    results,
    isSearching,
    runSearch,
    pickResult: (result: PlaceSearchResult) => {
      choose(result, 15)
      setResults([])
    },
    locate: nearMe.locate,
    isLocating: nearMe.isLocating,
  }
}
