import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Plan } from '../../plans/types'
import type { MapViewProps } from '../components/MapView'
import type { MapPoint } from '../types'
import { MapPage } from './MapPage'

vi.mock('../components/MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label} data-line={JSON.stringify(props.line ?? null)} data-markers={JSON.stringify((props.markers ?? []).map((marker) => marker.id))}>
      <button type="button" onClick={() => props.onBoundsChange?.({ south: 33.4, west: 36.2, north: 33.6, east: 36.4 })}>
        تغيير الحدود
      </button>
      {(props.markers ?? []).map((marker) => (
        <button type="button" key={marker.id} onClick={() => props.onMarkerSelect?.(marker.id)}>
          علامة {marker.title}
        </button>
      ))}
    </div>
  ),
}))

afterEach(() => {
  vi.unstubAllGlobals()
})

const citadel: MapPoint = { id: 3, type: 'place', name: 'قلعة دمشق', latitude: 33.51167, longitude: 36.30194, avg_rating: null, ratings_count: 0, tags: [] }
const plan = { id: 11, title: 'رحلة إلى دمشق', start_date: '2027-01-02', duration_days: 3, start_latitude: '33.5138000', start_longitude: '36.2765000', items: [] } as unknown as Plan
const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }
const roadRoute = {
  geometry: { type: 'LineString', coordinates: [[36.2765, 33.5138], [36.29, 33.52], [36.30194, 33.51167]] },
  distance_km: 5.4,
  duration_minutes: 11,
  approximate: false,
}

function mockRoute(overrides: Partial<Plan> = {}, route: object = { data: roadRoute }, routeStatus = 200) {
  return mockApi([
    { url: '/map/points', body: { data: [citadel], meta: { truncated: false, limit: 300 } } },
    { url: '/governorates', body: { data: [] } },
    { url: '/interests', body: { data: [] } },
    { url: '/categories', body: { data: [] } },
    { url: '/plans', body: { data: [plan], meta } },
    { url: '/plans/11', body: { data: { ...plan, ...overrides } } },
    { url: '/route', status: routeStatus, body: route },
  ])
}

function renderMap(auth = makeAuth({ user: makeUser() })) {
  return renderRoutes([{ path: '/map', element: <MapPage /> }], { path: '/map', auth })
}

async function openRoutePanel() {
  await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
  await userEvent.click(await screen.findByRole('button', { name: 'علامة قلعة دمشق' }))
  await userEvent.click(screen.getByRole('button', { name: 'المسار إلى هنا' }))
}

const routeRequests = (requests: ReturnType<typeof mockApi>) => requests.filter((request) => request.url === '/route')
const locateInPanel = () =>
  userEvent.click(within(screen.getByRole('heading', { name: /المسار إلى/ }).closest('div')!).getByRole('button', { name: 'موقعي' }))
const region = () => screen.getByRole('region', { name: 'خريطة الأماكن والخدمات' })

describe('route to a place', () => {
  it('draws the route from the start point of the chosen plan', async () => {
    const requests = mockRoute()
    renderMap()
    await openRoutePanel()
    expect(routeRequests(requests)).toHaveLength(0)

    await userEvent.selectOptions(await screen.findByLabelText('ابدأ من خطة'), '11')

    expect(await screen.findByText('5.4 كم · 11 دقيقة')).toBeInTheDocument()
    expect(screen.getByText('نقطة البداية: نقطة بداية الخطة')).toBeInTheDocument()
    expect(routeRequests(requests)[0].params).toEqual({ from: '33.5138,36.2765', to: '33.51167,36.30194' })
    expect(JSON.parse(region().getAttribute('data-line')!)).toEqual([[33.5138, 36.2765], [33.52, 36.29], [33.51167, 36.30194]])
    expect(JSON.parse(region().getAttribute('data-markers')!)).toContain('route-start')
  })

  it('starts from the first located item when the plan has no start point', async () => {
    const requests = mockRoute({
      start_latitude: null,
      start_longitude: null,
      items: [{ id: 5, item_type: 'place', day_no: 1, start_time: '09:00', place: { id: 9, name: 'قصر العظم', latitude: '33.5100', longitude: '36.3000' }, service: null }] as Plan['items'],
    })
    renderMap()
    await openRoutePanel()

    await userEvent.selectOptions(await screen.findByLabelText('ابدأ من خطة'), '11')

    expect(await screen.findByText('نقطة البداية: أول عنصر في الخطة: قصر العظم')).toBeInTheDocument()
    await waitFor(() => expect(routeRequests(requests)[0]?.params).toEqual({ from: '33.51,36.3', to: '33.51167,36.30194' }))
  })

  it('explains when the plan has nothing to start from and asks for no route', async () => {
    const requests = mockRoute({ start_latitude: null, start_longitude: null, items: [] })
    renderMap()
    await openRoutePanel()

    await userEvent.selectOptions(await screen.findByLabelText('ابدأ من خطة'), '11')

    expect(await screen.findByText(/لا توجد نقطة بداية في هذه الخطة/)).toBeInTheDocument()
    expect(routeRequests(requests)).toHaveLength(0)
  })

  it('starts from my location only after the button, inside Syria', async () => {
    const getCurrentPosition = vi.fn((success: PositionCallback) => success({ coords: { latitude: 33.5, longitude: 36.28 } } as GeolocationPosition))
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition } })
    const requests = mockRoute()
    renderMap()
    await openRoutePanel()

    expect(getCurrentPosition).not.toHaveBeenCalled()
    await locateInPanel()

    expect(await screen.findByText('نقطة البداية: موقعي')).toBeInTheDocument()
    await waitFor(() => expect(routeRequests(requests)[0]?.params).toEqual({ from: '33.5,36.28', to: '33.51167,36.30194' }))
  })

  it('changes nothing when my location is outside Syria or refused', async () => {
    vi.stubGlobal('navigator', {
      ...navigator,
      geolocation: { getCurrentPosition: (success: PositionCallback) => success({ coords: { latitude: 30.0444, longitude: 31.2357 } } as GeolocationPosition) },
    })
    const requests = mockRoute()
    const { unmount } = renderMap()
    await openRoutePanel()

    await locateInPanel()

    expect(screen.getByText('هذا الموقع خارج سوريا.')).toBeInTheDocument()
    expect(screen.queryByText(/نقطة البداية:/)).not.toBeInTheDocument()
    expect(routeRequests(requests)).toHaveLength(0)
    unmount()

    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition: (_: unknown, fail: () => void) => fail() } })
    renderMap()
    await openRoutePanel()
    await locateInPanel()
    expect(screen.getByText(/تعذّر تحديد موقعك/)).toBeInTheDocument()
  })

  it('marks a straight-line route as approximate', async () => {
    mockRoute({}, { data: { ...roadRoute, approximate: true } })
    renderMap()
    await openRoutePanel()

    await userEvent.selectOptions(await screen.findByLabelText('ابدأ من خطة'), '11')

    expect(await screen.findByText('تقريبي (خط مستقيم)')).toBeInTheDocument()
  })

  it('shows the error when the route cannot be asked for', async () => {
    mockRoute({}, { message: 'تجاوزت الحد المسموح.' }, 429)
    renderMap()
    await openRoutePanel()

    await userEvent.selectOptions(await screen.findByLabelText('ابدأ من خطة'), '11')

    expect(await screen.findByRole('alert')).toBeInTheDocument()
    expect(JSON.parse(region().getAttribute('data-line')!)).toBeNull()
  })

  it('hides the route and its start marker', async () => {
    mockRoute()
    renderMap()
    await openRoutePanel()
    await userEvent.selectOptions(await screen.findByLabelText('ابدأ من خطة'), '11')
    await screen.findByText('5.4 كم · 11 دقيقة')

    await userEvent.click(screen.getByRole('button', { name: 'إخفاء المسار' }))

    expect(screen.queryByText('5.4 كم · 11 دقيقة')).not.toBeInTheDocument()
    expect(JSON.parse(region().getAttribute('data-line')!)).toBeNull()
    expect(JSON.parse(region().getAttribute('data-markers')!)).not.toContain('route-start')
  })

  it.each([
    ['a guest', makeAuth()],
    ['a provider', makeAuth({ user: makeUser({ role: 'provider' }) })],
  ])('is not offered to %s', async (_, auth) => {
    mockRoute()
    renderMap(auth)
    await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
    await userEvent.click(await screen.findByRole('button', { name: 'علامة قلعة دمشق' }))

    expect(screen.queryByRole('button', { name: 'المسار إلى هنا' })).not.toBeInTheDocument()
  })
})
