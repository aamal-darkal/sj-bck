import { createEvent, fireEvent, render, screen } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { MapView } from './MapView'

function wheel(init: WheelEventInit) {
  const pane = screen.getByRole('region', { name: 'الخريطة' }).querySelector('.leaflet-map-pane')!
  const event = createEvent.wheel(pane, { deltaY: 100, ...init })
  fireEvent(pane, event)

  return event
}

describe('MapView', () => {
  afterEach(() => {
    vi.useRealTimers()
  })

  it('leaves plain scrolling to the page and zooms on a pinch', () => {
    // The zoom itself starts on a timer, which must not outlive the map.
    vi.useFakeTimers()
    render(<MapView label="الخريطة" initialView={{ latitude: 33.5, longitude: 36.3, zoom: 10 }} />)

    expect(wheel({ ctrlKey: false }).defaultPrevented).toBe(false)
    expect(wheel({ ctrlKey: true }).defaultPrevented).toBe(true)
  })
})
