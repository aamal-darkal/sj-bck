import { createEvent, fireEvent, render, screen, within } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { MemoryRouter } from 'react-router'
import { MapView } from './MapView'
import { PointPopup } from './PointPopup'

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

  it('shows a bubble with shortcuts over the selected marker only', () => {
    const onRoute = vi.fn()
    const onPopupClose = vi.fn()
    const hotel = { id: 7, type: 'provider' as const, name: 'فندق الياسمين', latitude: 33.5, longitude: 36.3, avg_rating: '4.50', ratings_count: 2, tags: [] }
    const view = (selectedId: string | null) => (
      <MemoryRouter>
        <MapView
          label="الخريطة"
          initialView={{ latitude: 33.5, longitude: 36.3, zoom: 10 }}
          markers={[{ id: 'provider:7', kind: 'provider', title: hotel.name, latitude: 33.5, longitude: 36.3 }]}
          selectedId={selectedId}
          popup={<PointPopup point={hotel} onRoute={onRoute} />}
          onPopupClose={onPopupClose}
        />
      </MemoryRouter>
    )
    const { rerender } = render(view('provider:7'))
    const map = within(screen.getByRole('region', { name: 'الخريطة' }))

    expect(map.getByText('فندق الياسمين')).toBeInTheDocument()
    expect(map.getByRole('link', { name: 'التفاصيل' })).toHaveAttribute('href', '/providers/7')
    fireEvent.click(map.getByRole('button', { name: 'المسار' }))
    expect(onRoute).toHaveBeenCalledOnce()
    expect(map.queryByRole('button', { name: 'أضف إلى خطة' })).not.toBeInTheDocument()

    expect(onPopupClose).not.toHaveBeenCalled()
    fireEvent.pointerDown(document.body)
    expect(onPopupClose).toHaveBeenCalledOnce()

    rerender(view(null))
    expect(map.queryByRole('link', { name: 'التفاصيل' })).not.toBeInTheDocument()
  })
})
