import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { useState } from 'react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import type { GeoPoint } from '../../../shared/geo/syria'
import type { PlaceSearcher } from '../types'
import type { MapViewProps } from './MapView'
import { PointField } from './PointField'
import { PointPicker } from './PointPicker'

vi.mock('./MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label} data-focus={JSON.stringify(props.focus ?? null)} data-markers={JSON.stringify(props.markers ?? [])} data-start={JSON.stringify(props.initialView ?? null)}>
      <button onClick={() => props.onMapClick?.({ latitude: 33.511388899, longitude: 36.306666781 })}>نقر داخل سوريا</button>
      <button onClick={() => props.onMapClick?.({ latitude: 30.0444, longitude: 31.2357 })}>نقر خارج سوريا</button>
    </div>
  ),
}))

afterEach(() => {
  vi.unstubAllGlobals()
})

const damascus: GeoPoint = { latitude: 33.51139, longitude: 36.30667 }
const markersOf = () => JSON.parse(screen.getByRole('region').getAttribute('data-markers')!) as unknown[]

function renderPicker(props: Partial<Parameters<typeof PointPicker>[0]> = {}) {
  const handlers = { onConfirm: vi.fn(), onCancel: vi.fn() }
  render(<PointPicker label="خريطة اختيار الموقع" value={null} {...handlers} {...props} />)
  return handlers
}

describe('point picker', () => {
  it('places one marker where the map is tapped and confirms the rounded point', async () => {
    const { onConfirm } = renderPicker()
    expect(screen.getByRole('button', { name: 'تأكيد الموقع' })).toBeDisabled()

    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))

    expect(markersOf()).toHaveLength(1)
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    expect(onConfirm).toHaveBeenCalledWith(damascus)
  })

  it('refuses a tap outside Syria and keeps the earlier point', async () => {
    renderPicker({ value: damascus })

    await userEvent.click(screen.getByRole('button', { name: 'نقر خارج سوريا' }))

    expect(screen.getByText('هذا الموقع خارج سوريا.')).toBeInTheDocument()
    expect(markersOf()).toEqual([expect.objectContaining({ latitude: 33.51139, longitude: 36.30667 })])
  })

  it('starts on the current point and offers removal only when a point exists', async () => {
    const onRemove = vi.fn()
    const { unmount } = render(<PointPicker label="خريطة" value={damascus} onConfirm={vi.fn()} onCancel={vi.fn()} onRemove={onRemove} />)

    expect(screen.getByRole('region')).toHaveAttribute('data-start', JSON.stringify({ ...damascus, zoom: 13 }))
    await userEvent.click(screen.getByRole('button', { name: 'إزالة الموقع' }))
    expect(onRemove).toHaveBeenCalled()
    unmount()

    render(<PointPicker label="خريطة" value={null} onConfirm={vi.fn()} onCancel={vi.fn()} onRemove={onRemove} />)
    expect(screen.queryByRole('button', { name: 'إزالة الموقع' })).not.toBeInTheDocument()
  })

  it('cancels without confirming', async () => {
    const { onConfirm, onCancel } = renderPicker()

    await userEvent.click(screen.getByRole('button', { name: 'إلغاء' }))

    expect(onCancel).toHaveBeenCalled()
    expect(onConfirm).not.toHaveBeenCalled()
  })

  it('uses the browser location only after the button, and only inside Syria', async () => {
    const getCurrentPosition = vi.fn((success: PositionCallback) => success({ coords: { latitude: 33.511388, longitude: 36.306666 } } as GeolocationPosition))
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition } })
    renderPicker()

    expect(getCurrentPosition).not.toHaveBeenCalled()
    await userEvent.click(screen.getByRole('button', { name: 'موقعي' }))

    expect(markersOf()).toHaveLength(1)
    expect(screen.getByRole('region')).toHaveAttribute('data-focus', JSON.stringify({ ...damascus, zoom: 15 }))
  })

  it('says so when the location is outside Syria or refused', async () => {
    vi.stubGlobal('navigator', {
      ...navigator,
      geolocation: { getCurrentPosition: (success: PositionCallback) => success({ coords: { latitude: 48.8566, longitude: 2.3522 } } as GeolocationPosition) },
    })
    const { unmount } = render(<PointPicker label="خريطة" value={null} onConfirm={vi.fn()} onCancel={vi.fn()} />)

    await userEvent.click(screen.getByRole('button', { name: 'موقعي' }))
    expect(screen.getByText('هذا الموقع خارج سوريا.')).toBeInTheDocument()
    expect(markersOf()).toHaveLength(0)
    unmount()

    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition: (_: unknown, fail: () => void) => fail() } })
    render(<PointPicker label="خريطة" value={null} onConfirm={vi.fn()} onCancel={vi.fn()} />)
    await userEvent.click(screen.getByRole('button', { name: 'موقعي' }))
    expect(screen.getByText(/تعذّر تحديد موقعك/)).toBeInTheDocument()
  })
})

describe('name search', () => {
  it('is hidden unless a search function is passed', () => {
    renderPicker()

    expect(screen.queryByLabelText('ابحث عن مكان بالاسم')).not.toBeInTheDocument()
  })

  it('searches only on Enter or the button, never while typing, and picks a result', async () => {
    const search = vi.fn<PlaceSearcher>().mockResolvedValue({ status: 'ok', results: [{ display_name: 'قلعة دمشق، دمشق', latitude: 33.51167, longitude: 36.30194 }] })
    const { onConfirm } = renderPicker({ search })
    const box = screen.getByLabelText('ابحث عن مكان بالاسم')

    await userEvent.type(box, 'قلعة دمشق')
    expect(search).not.toHaveBeenCalled()
    expect(screen.getByRole('button', { name: 'بحث' })).toBeEnabled()

    await userEvent.type(box, '{Enter}')
    await waitFor(() => expect(search).toHaveBeenCalledTimes(1))
    expect(search).toHaveBeenCalledWith('قلعة دمشق')

    await userEvent.click(await screen.findByRole('button', { name: 'قلعة دمشق، دمشق' }))
    expect(screen.queryByRole('list', { name: 'نتائج البحث' })).not.toBeInTheDocument()
    expect(screen.getByRole('region')).toHaveAttribute('data-focus', JSON.stringify({ latitude: 33.51167, longitude: 36.30194, zoom: 15 }))

    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    expect(onConfirm).toHaveBeenCalledWith({ latitude: 33.51167, longitude: 36.30194 })

    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(search).toHaveBeenCalledTimes(2))
  })

  it('does not search for a single character', async () => {
    const search = vi.fn<PlaceSearcher>()
    renderPicker({ search })

    await userEvent.type(screen.getByLabelText('ابحث عن مكان بالاسم'), 'د{Enter}')

    expect(screen.getByRole('button', { name: 'بحث' })).toBeDisabled()
    expect(search).not.toHaveBeenCalled()
  })

  it.each([
    ['ok', /لم يُعثر على نتائج/],
    ['busy', /مشغولة/],
    ['unavailable', /غير متاح/],
  ] as const)('falls back to tapping the map when the status is %s', async (status, message) => {
    renderPicker({ search: vi.fn<PlaceSearcher>().mockResolvedValue({ status, results: [] }) })

    await userEvent.type(screen.getByLabelText('ابحث عن مكان بالاسم'), 'قرية{Enter}')

    expect(await screen.findByText(message)).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))
    expect(markersOf()).toHaveLength(1)
  })

  it('handles a failed request softly', async () => {
    renderPicker({ search: vi.fn<PlaceSearcher>().mockRejectedValue(new Error('429')) })

    await userEvent.type(screen.getByLabelText('ابحث عن مكان بالاسم'), 'قرية{Enter}')

    expect(await screen.findByText(/غير متاح/)).toBeInTheDocument()
  })

  it('does not submit a surrounding form when Enter is pressed in the search box', async () => {
    const onSubmit = vi.fn((event: { preventDefault: () => void }) => event.preventDefault())
    render(
      <form onSubmit={onSubmit}>
        <PointPicker label="خريطة" value={null} onConfirm={vi.fn()} onCancel={vi.fn()} search={vi.fn<PlaceSearcher>().mockResolvedValue({ status: 'ok', results: [] })} />
      </form>,
    )

    await userEvent.type(screen.getByLabelText('ابحث عن مكان بالاسم'), 'حلب{Enter}')

    expect(onSubmit).not.toHaveBeenCalled()
  })
})

function Harness({ required = false, initial = null }: { required?: boolean; initial?: GeoPoint | null }) {
  const [value, setValue] = useState<GeoPoint | null>(initial)
  return <PointField label="موقع الخدمة" value={value} onChange={setValue} required={required} error={undefined} />
}

describe('point field', () => {
  it('opens the picker, saves the point and shows the status', async () => {
    render(<Harness />)
    expect(screen.getByText('لم يُحدد موقع.')).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'تحديد الموقع على الخريطة' }))
    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))

    expect(screen.getByText('تم تحديد الموقع.')).toBeInTheDocument()
    expect(screen.queryByRole('region')).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تعديل الموقع على الخريطة' })).toBeInTheDocument()
  })

  it('removes an optional location but not a required one', async () => {
    const { unmount } = render(<Harness initial={damascus} />)

    await userEvent.click(screen.getByRole('button', { name: 'إزالة الموقع' }))
    expect(screen.getByText('لم يُحدد موقع.')).toBeInTheDocument()
    unmount()

    render(<Harness initial={damascus} required />)
    expect(screen.queryByRole('button', { name: 'إزالة الموقع' })).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'تعديل الموقع على الخريطة' }))
    expect(screen.queryByRole('button', { name: 'إزالة الموقع' })).not.toBeInTheDocument()
  })

  it('shows a validation error from the form', () => {
    render(<PointField label="موقع الخدمة" value={null} onChange={vi.fn()} error="حدد الموقع." />)

    expect(screen.getByRole('alert')).toHaveTextContent('حدد الموقع.')
  })
})
