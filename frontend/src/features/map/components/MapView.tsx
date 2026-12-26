import * as L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import { useEffect, useRef } from 'react'
import { syriaBounds, type GeoPoint } from '../../../shared/geo/syria'
import type { MapBounds } from '../types'
import styles from './MapView.module.css'

export type MarkerKind = 'place' | 'service' | 'point' | 'start' | 'end'

export type MapMarker = GeoPoint & {
  id: string
  kind: MarkerKind
  title: string
}

export type MapViewProps = {
  label: string
  markers?: MapMarker[]
  selectedId?: string | null
  /** A route as [latitude, longitude] pairs; the map zooms to fit it. */
  line?: [number, number][] | null
  /** Moves the map when the object changes. */
  focus?: (GeoPoint & { zoom?: number }) | null
  /** Where the map starts; Syria as a whole when missing. */
  initialView?: (GeoPoint & { zoom: number }) | null
  onBoundsChange?: (bounds: MapBounds) => void
  onMarkerSelect?: (id: string) => void
  onMapClick?: (point: GeoPoint) => void
}

const tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'
const attribution = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'

const kindTokens: Record<MarkerKind, string> = {
  place: '--color-map-place',
  service: '--color-map-service',
  point: '--color-map-point',
  start: '--color-map-point',
  end: '--color-map-place',
}

function token(name: string): string {
  return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || '#424242'
}

/** Scrolling over the map scrolls the page. Pinching a touchpad arrives as a wheel event with Ctrl, and that one zooms. */
function ignorePlainScroll(event: WheelEvent) {
  if (!event.ctrlKey) {
    event.stopPropagation()
  }
}

/** The only place that talks to Leaflet: it draws markers and a route and reports the visible area and taps. */
export function MapView({ label, markers = [], selectedId = null, line = null, focus = null, initialView = null, onBoundsChange, onMarkerSelect, onMapClick }: MapViewProps) {
  const container = useRef<HTMLDivElement>(null)
  const map = useRef<L.Map | null>(null)
  const markerLayer = useRef<L.LayerGroup | null>(null)
  const lineLayer = useRef<L.LayerGroup | null>(null)
  const handlers = useRef({ onBoundsChange, onMarkerSelect, onMapClick })
  const startView = useRef(initialView)

  useEffect(() => {
    handlers.current = { onBoundsChange, onMarkerSelect, onMapClick }
  })

  useEffect(() => {
    const element = container.current!
    element.addEventListener('wheel', ignorePlainScroll, { capture: true, passive: true })
    const instance = L.map(element, { zoomControl: false, minZoom: 5 })
    L.control.zoom({ position: 'topright' }).addTo(instance)
    L.tileLayer(tileUrl, { attribution, maxZoom: 18 }).addTo(instance)
    markerLayer.current = L.layerGroup().addTo(instance)
    lineLayer.current = L.layerGroup().addTo(instance)

    instance.on('moveend', () => {
      const bounds = instance.getBounds()
      handlers.current.onBoundsChange?.({ south: bounds.getSouth(), west: bounds.getWest(), north: bounds.getNorth(), east: bounds.getEast() })
    })
    instance.on('click', (event: L.LeafletMouseEvent) => handlers.current.onMapClick?.({ latitude: event.latlng.lat, longitude: event.latlng.lng }))

    const start = startView.current
    if (start) {
      instance.setView([start.latitude, start.longitude], start.zoom)
    } else {
      instance.fitBounds([
        [syriaBounds.latitude[0], syriaBounds.longitude[0]],
        [syriaBounds.latitude[1], syriaBounds.longitude[1]],
      ])
    }

    const resize = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(() => instance.invalidateSize())
    resize?.observe(element)
    map.current = instance

    return () => {
      resize?.disconnect()
      element.removeEventListener('wheel', ignorePlainScroll, { capture: true })
      instance.remove()
      map.current = null
    }
  }, [])

  useEffect(() => {
    const layer = markerLayer.current!
    layer.clearLayers()

    for (const marker of markers) {
      const color = token(kindTokens[marker.kind])
      const isSelected = marker.id === selectedId
      const circle = L.circleMarker([marker.latitude, marker.longitude], {
        radius: isSelected ? 11 : 8,
        color: token('--color-surface'),
        weight: isSelected ? 3 : 2,
        fillColor: color,
        fillOpacity: 0.95,
      })
      circle.bindTooltip(marker.title)
      circle.on('click', (event) => {
        L.DomEvent.stopPropagation(event)
        handlers.current.onMarkerSelect?.(marker.id)
      })
      layer.addLayer(circle)
    }
  }, [markers, selectedId])

  useEffect(() => {
    const layer = lineLayer.current!
    layer.clearLayers()

    if (line && line.length > 1) {
      const polyline = L.polyline(line, { color: token('--color-map-route'), weight: 5, opacity: 0.85 })
      layer.addLayer(polyline)
      map.current?.fitBounds(polyline.getBounds(), { padding: [32, 32] })
    }
  }, [line])

  useEffect(() => {
    if (focus && map.current) {
      map.current.setView([focus.latitude, focus.longitude], focus.zoom ?? map.current.getZoom())
    }
  }, [focus])

  return <div ref={container} className={styles.map} role="region" aria-label={label} dir="ltr" />
}
