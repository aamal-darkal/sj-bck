import { fireEvent, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mockApi, renderRoutes } from '../../../test/render'
import type { MapViewProps } from '../components/MapView'
import { normalizeFilters, initialMapFilters } from '../hooks/useMap'
import type { MapPoint } from '../types'
import { MapPage } from './MapPage'

vi.mock('../components/MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label} data-focus={JSON.stringify(props.focus ?? null)}>
      <button onClick={() => props.onBoundsChange?.({ south: 33.4, west: 36.2, north: 33.6, east: 36.4 })}>تغيير الحدود</button>
      {(props.markers ?? []).map((marker) => (
        <button key={marker.id} onClick={() => props.onMarkerSelect?.(marker.id)}>
          علامة {marker.title}
        </button>
      ))}
    </div>
  ),
}))

const citadel: MapPoint = { id: 3, type: 'place', name: 'قلعة دمشق', latitude: 33.51167, longitude: 36.30194, avg_rating: '4.40', ratings_count: 5, tags: ['تاريخ'] }
const hotel: MapPoint = { id: 7, type: 'provider', name: 'فندق الياسمين', latitude: 33.52, longitude: 36.31, avg_rating: null, ratings_count: 0, tags: ['فندق'] }

function mockMap(points: MapPoint[] = [citadel, hotel], meta = { truncated: false, limit: 300 }) {
  return mockApi([
    { url: '/map/points', body: { data: points, meta } },
    { url: '/providers/7', body: { data: { id: 7, services: [{ id: 21, name: 'غرفة مزدوجة', price: '40.00', pricing_unit: 'per_night' }] } } },
    { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }] } },
    { url: '/interests', body: { data: [{ id: 2, short_name: 'تاريخ', question_text: '؟', is_active: true }] } },
    { url: '/categories', body: { data: [{ id: 4, name: 'إقامة', offers_group_trips: false, trip_types: [], sub_categories: [] }] } },
  ])
}

function renderMap(path = '/map') {
  return renderRoutes([{ path: '/map', element: <MapPage /> }, { path: '/places/:id', element: <p>صفحة المكان</p> }], { path })
}

const pointRequests = (requests: ReturnType<typeof mockApi>) => requests.filter((request) => request.url === '/map/points')

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('map page', () => {
  it('asks for points only once the map reports its visible area', async () => {
    const requests = mockMap()
    renderMap()

    expect(pointRequests(requests)).toHaveLength(0)
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    await waitFor(() => expect(pointRequests(requests)).toHaveLength(1))
    expect(pointRequests(requests)[0].params).toMatchObject({ type: 'both', bounds: '33.4,36.2,33.6,36.4' })
    expect(await screen.findByRole('button', { name: 'علامة قلعة دمشق' })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'علامة فندق الياسمين' })).toBeInTheDocument()
  })

  it('shows the details card of a tapped marker with a link to the right page and closes it', async () => {
    mockMap()
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    await userEvent.click(await screen.findByRole('button', { name: 'علامة قلعة دمشق' }))

    const card = screen.getByRole('heading', { name: 'قلعة دمشق', level: 2 }).closest('div')!
    expect(card).toHaveTextContent('★ 4.4 (5 تقييمات)')
    expect(within(card).getByRole('link', { name: 'عرض التفاصيل' })).toHaveAttribute('href', '/places/3')

    await userEvent.click(within(card).getByRole('button', { name: 'إغلاق' }))
    expect(screen.queryByRole('heading', { name: 'قلعة دمشق', level: 2 })).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'علامة فندق الياسمين' }))
    expect(screen.getByRole('link', { name: 'عرض التفاصيل' })).toHaveAttribute('href', '/providers/7')
    expect(await screen.findByRole('link', { name: 'غرفة مزدوجة' })).toHaveAttribute('href', '/services/21')
    expect(screen.getByText('40 $ لليلة')).toBeInTheDocument()
    expect(screen.getByText('لا توجد تقييمات')).toBeInTheDocument()
  })

  it('moves the map to a point chosen from the list', async () => {
    mockMap()
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    const list = await screen.findByRole('list', { name: 'النقاط في المنطقة الظاهرة' })
    await userEvent.click(within(list).getByRole('button', { name: /فندق الياسمين/ }))

    expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute('data-focus', JSON.stringify({ latitude: 33.52, longitude: 36.31 }))
    expect(within(list).getByRole('button', { name: /فندق الياسمين/ })).toHaveAttribute('aria-pressed', 'true')
  })

  it('shows only the filters that belong to the chosen kind and sends them', async () => {
    const requests = mockMap()
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
    await screen.findByRole('button', { name: 'علامة قلعة دمشق' })

    expect(screen.queryByLabelText('المكان')).not.toBeInTheDocument()
    await userEvent.selectOptions(await screen.findByLabelText('تصنيف الخدمات'), '4')
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))
    await waitFor(() => expect(pointRequests(requests).at(-1)?.params).toMatchObject({ type: 'both', category_id: '4' }))

    await userEvent.click(screen.getByLabelText('خدمات'))
    expect(screen.queryByLabelText('تصنيف الخدمات')).not.toBeInTheDocument()
    await userEvent.selectOptions(await screen.findByLabelText('المحافظة'), '1')
    await userEvent.click(screen.getByLabelText('دخول مجاني فقط'))
    await userEvent.type(screen.getByLabelText('بحث'), 'قلعة')
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    await waitFor(() => expect(pointRequests(requests).at(-1)?.params).toMatchObject({ type: 'places', governorate_id: '1', free: 1, search: 'قلعة' }))

    await userEvent.click(screen.getByLabelText('أماكن'))
    expect(screen.queryByLabelText('المكان')).not.toBeInTheDocument()
    await userEvent.selectOptions(await screen.findByLabelText('تصنيف الخدمات'), '4')
    await userEvent.click(screen.getByLabelText('خدمات قابلة للحجز فقط'))
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    await waitFor(() => expect(pointRequests(requests).at(-1)?.params).toMatchObject({ type: 'services', category_id: '4', bookable: 1 }))
    expect(pointRequests(requests).at(-1)?.params).toMatchObject({ governorate_id: '1', free: undefined })
  })

  it('warns when the result was cut and says when nothing is in view', async () => {
    mockMap([citadel], { truncated: true, limit: 300 })
    const { unmount } = renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    expect(await screen.findByText(/النتائج كثيرة/)).toBeInTheDocument()
    unmount()

    mockMap([])
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    expect(await screen.findByText('لا توجد نقاط في المنطقة الظاهرة.')).toBeInTheDocument()
  })

  it('tells the user when the points cannot be loaded', async () => {
    mockApi([{ url: '/map/points', status: 500 }])
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    expect(await screen.findByText(/تعذّر تحميل النقاط/)).toBeInTheDocument()
  })
})

describe('opened on a place', () => {
  const place = { id: 3, name: 'قلعة دمشق', latitude: '33.5116670', longitude: '36.3019440', is_active: true }

  it('moves to the place from the address and shows its card once the points arrive', async () => {
    const requests = mockApi([
      { url: '/places/3', body: { data: place } },
      { url: '/map/points', body: { data: [citadel], meta: { truncated: false, limit: 300 } } },
      { url: '/governorates', body: { data: [] } },
      { url: '/interests', body: { data: [] } },
      { url: '/categories', body: { data: [] } },
    ])
    renderMap('/map?place=3')

    await waitFor(() =>
      expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute('data-focus', JSON.stringify({ latitude: 33.511667, longitude: 36.301944, zoom: 15 })),
    )
    expect(screen.queryByRole('heading', { name: 'قلعة دمشق', level: 2 })).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    expect(await screen.findByRole('heading', { name: 'قلعة دمشق', level: 2 })).toBeInTheDocument()
    expect(requests.filter((request) => request.url === '/places/3')).toHaveLength(1)
  })

  it.each(['/map?place=abc', '/map?place=0', '/map?place=-2', '/map?place=1.5', '/map'])('ignores %s', async (path) => {
    const requests = mockMap()
    renderMap(path)
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
    await screen.findByRole('button', { name: 'علامة قلعة دمشق' })

    expect(requests.some((request) => request.url.startsWith('/places/'))).toBe(false)
    expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute('data-focus', 'null')
  })

  it('still shows the map when the place cannot be loaded', async () => {
    mockApi([
      { url: '/places/9', status: 404 },
      { url: '/map/points', body: { data: [citadel], meta: { truncated: false, limit: 300 } } },
      { url: '/governorates', body: { data: [] } },
      { url: '/interests', body: { data: [] } },
      { url: '/categories', body: { data: [] } },
    ])
    renderMap('/map?place=9')
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))

    expect(await screen.findByRole('button', { name: 'علامة قلعة دمشق' })).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute('data-focus', 'null')
  })
})

describe('my location', () => {
  const locate = (latitude: number, longitude: number) =>
    vi.stubGlobal('navigator', {
      ...navigator,
      geolocation: { getCurrentPosition: (success: PositionCallback) => success({ coords: { latitude, longitude } } as GeolocationPosition) },
    })

  it('centers the map on the user only after the button is pressed', async () => {
    const getCurrentPosition = vi.fn((success: PositionCallback) => success({ coords: { latitude: 33.511388, longitude: 36.306666 } } as GeolocationPosition))
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition } })
    mockMap()
    renderMap()

    expect(getCurrentPosition).not.toHaveBeenCalled()
    await userEvent.click(screen.getByRole('button', { name: 'موقعي' }))

    expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute(
      'data-focus',
      JSON.stringify({ latitude: 33.51139, longitude: 36.30667, zoom: 13 }),
    )
  })

  it('does not move the map when the location is outside Syria', async () => {
    locate(30.0444, 31.2357)
    mockMap()
    renderMap()

    await userEvent.click(screen.getByRole('button', { name: 'موقعي' }))

    expect(screen.getByText('هذا الموقع خارج سوريا.')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute('data-focus', 'null')
  })

  it('keeps the map usable when the location is refused', async () => {
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition: (_: unknown, fail: () => void) => fail() } })
    mockMap()
    renderMap()

    await userEvent.click(screen.getByRole('button', { name: 'موقعي' }))

    expect(screen.getByText(/تعذّر تحديد موقعك/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تغيير الحدود' })).toBeEnabled()
  })
})

describe('near me', () => {
  it('shows only points within the chosen distance, and everything again when turned off', async () => {
    vi.stubGlobal('navigator', {
      ...navigator,
      geolocation: { getCurrentPosition: (success: PositionCallback) => success({ coords: { latitude: 33.511, longitude: 36.306 } } as GeolocationPosition) },
    })
    const requests = mockMap()
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
    expect(screen.queryByRole('slider')).not.toBeInTheDocument()

    await userEvent.click(screen.getByLabelText('القريبة مني'))
    fireEvent.change(screen.getByRole('slider', { name: 'المسافة: 10 كم' }), { target: { value: '15' } })
    expect(screen.getByRole('slider', { name: 'المسافة: 15 كم' })).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    await waitFor(() => expect(pointRequests(requests).at(-1)?.params).toMatchObject({ near: '33.511,36.306', radius_km: 15 }))
    expect(screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })).toHaveAttribute('data-focus', JSON.stringify({ latitude: 33.511, longitude: 36.306, zoom: 10 }))

    await userEvent.click(screen.getByLabelText('القريبة مني'))
    await userEvent.type(screen.getByLabelText('بحث'), 'قلعة')
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))
    await waitFor(() => expect(pointRequests(requests).at(-1)?.params).toMatchObject({ search: 'قلعة', near: undefined, radius_km: undefined }))
  })

  it('explains when the location is refused and keeps the points', async () => {
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition: (_: unknown, fail: () => void) => fail() } })
    const requests = mockMap()
    renderMap()
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
    await screen.findByRole('button', { name: 'علامة قلعة دمشق' })

    await userEvent.click(screen.getByLabelText('القريبة مني'))
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    expect(screen.getByText(/تعذّر تحديد موقعك/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'علامة قلعة دمشق' })).toBeInTheDocument()
    expect(pointRequests(requests)).toHaveLength(1)
  })
})

describe('filters', () => {
  it('clears the filters of a kind that is not shown', () => {
    const filters = { ...initialMapFilters, governorate_id: '1', free: true, outdoor: '1' as const, category_id: '4', bookable: true }

    expect(normalizeFilters({ ...filters, type: 'both' })).toMatchObject({ governorate_id: '1', free: false, outdoor: '', category_id: '4', bookable: false })
    expect(normalizeFilters({ ...filters, type: 'places' })).toMatchObject({ governorate_id: '1', free: true, category_id: '', bookable: false })
    expect(normalizeFilters({ ...filters, type: 'services' })).toMatchObject({ governorate_id: '1', free: false, category_id: '4', bookable: true })
  })
})
