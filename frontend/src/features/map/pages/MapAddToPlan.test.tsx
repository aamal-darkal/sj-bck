import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Plan } from '../../plans/types'
import type { MapViewProps } from '../components/MapView'
import type { MapPoint } from '../types'
import { MapPage } from './MapPage'

vi.mock('../components/MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label}>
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

const citadel: MapPoint = { id: 3, type: 'place', name: 'قلعة دمشق', latitude: 33.51167, longitude: 36.30194, avg_rating: null, ratings_count: 0, tags: [] }
const hotel: MapPoint = { id: 7, type: 'provider', name: 'فندق الياسمين', latitude: 33.52, longitude: 36.31, avg_rating: null, ratings_count: 0, tags: [] }

const plan = {
  id: 11,
  title: 'رحلة إلى دمشق',
  trip_type: 'tourism',
  start_date: '2027-01-02',
  duration_days: 3,
  travellers: 1,
  budget: null,
  transport_mode_id: null,
  transport_mode: null,
  start_latitude: null,
  start_longitude: null,
  cost_min: null,
  cost_max: null,
} as Plan

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }
const base = [
  { url: '/map/points', body: { data: [citadel, hotel], meta: { truncated: false, limit: 300 } } },
  { url: '/governorates', body: { data: [] } },
  { url: '/providers/7', body: { data: { id: 7, services: [{ id: 21, name: 'غرفة مزدوجة', price: '40.00', pricing_unit: 'per_night' }, { id: 22, name: 'جناح', price: '90.00', pricing_unit: 'per_night' }] } } },
  { url: '/interests', body: { data: [] } },
  { url: '/categories', body: { data: [] } },
]
const tourist = makeAuth({ user: makeUser() })

function renderMap(auth = tourist) {
  return renderRoutes([{ path: '/map', element: <MapPage /> }, { path: '/login', element: <p>تسجيل الدخول</p> }], { path: '/map', auth })
}

async function openMarker(name: string) {
  await userEvent.click(screen.getByRole('button', { name: 'تغيير الحدود' }))
  await userEvent.click(await screen.findByRole('button', { name: `علامة ${name}` }))
}

describe('add to plan from the map', () => {
  it('adds a place to a chosen plan, day and times', async () => {
    const requests = mockApi([
      ...base,
      { url: '/plans', body: { data: [plan], meta } },
      { method: 'POST', url: '/plans/11/items', status: 201, body: { data: plan } },
    ])
    renderMap()
    await openMarker('قلعة دمشق')

    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى خطة' }))
    expect(screen.queryByRole('form', { name: 'إضافة إلى الخطة' })).not.toBeInTheDocument()
    await userEvent.selectOptions(await screen.findByLabelText('الخطة'), '11')
    await userEvent.selectOptions(screen.getByLabelText('اليوم'), '2')
    await userEvent.clear(screen.getByLabelText('من الساعة'))
    await userEvent.type(screen.getByLabelText('من الساعة'), '09:30')
    await userEvent.clear(screen.getByLabelText('إلى الساعة'))
    await userEvent.type(screen.getByLabelText('إلى الساعة'), '11:00')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى الخطة' }))

    expect(await screen.findByText(/تمت الإضافة إلى «رحلة إلى دمشق»/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'فتح الخطة' })).toHaveAttribute('href', '/plans/11')
    expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
      item_type: 'place',
      day_no: 2,
      place_id: 3,
      start_time: '09:30',
      end_time: '11:00',
    })
  })

  it('sends the tourist to choose the hospital first when a medical plan has none', async () => {
    mockApi([...base, { url: '/plans', body: { data: [{ ...plan, trip_type: 'medical', anchor_service_id: null }], meta } }])
    renderMap()
    await openMarker('قلعة دمشق')

    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى خطة' }))
    await userEvent.selectOptions(await screen.findByLabelText('الخطة'), '11')

    expect(screen.getByText(/اختر المشفى أو المركز الطبي لهذه الخطة أولاً/)).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'فتح الخطة' })).toHaveAttribute('href', '/plans/11')
    expect(screen.queryByRole('form', { name: 'إضافة إلى الخطة' })).not.toBeInTheDocument()
  })

  it('adds a chosen service of a provider, also as a stay with a departure day', async () => {
    const requests = mockApi([
      ...base,
      { url: '/plans', body: { data: [plan], meta } },
      { method: 'POST', url: '/plans/11/items', status: 201, body: { data: plan } },
    ])
    renderMap()
    await openMarker('فندق الياسمين')

    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى خطة' }))
    await userEvent.selectOptions(await screen.findByLabelText('الخطة'), '11')
    expect(screen.queryByRole('form', { name: 'إضافة إلى الخطة' })).not.toBeInTheDocument()
    await userEvent.selectOptions(screen.getByLabelText('الخدمة'), '22')
    await userEvent.selectOptions(screen.getByLabelText('نوع الإضافة'), 'stay')
    await userEvent.selectOptions(screen.getByLabelText('يوم المغادرة'), '3')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى الخطة' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ item_type: 'stay', day_no: 1, end_day_no: 3, service_id: 22 })
  })

  it('shows the server error when the times clash', async () => {
    mockApi([
      ...base,
      { url: '/plans', body: { data: [plan], meta } },
      { method: 'POST', url: '/plans/11/items', status: 422, body: { message: 'x', errors: { start_time: ['يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.'] } } },
    ])
    renderMap()
    await openMarker('قلعة دمشق')

    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى خطة' }))
    await userEvent.selectOptions(await screen.findByLabelText('الخطة'), '11')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى الخطة' }))

    expect(await screen.findByText('يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.')).toBeInTheDocument()
    expect(screen.queryByText(/تمت الإضافة/)).not.toBeInTheDocument()
  })

  it('points to plan creation when the tourist has no plans', async () => {
    mockApi([...base, { url: '/plans', body: { data: [], meta: { ...meta, total: 0 } } }])
    renderMap()
    await openMarker('قلعة دمشق')

    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى خطة' }))

    expect(await screen.findByRole('link', { name: 'أنشئ خطة جديدة' })).toHaveAttribute('href', '/plans/new')
  })

  it('closes the panel when another point is chosen', async () => {
    mockApi([...base, { url: '/plans', body: { data: [plan], meta } }])
    renderMap()
    await openMarker('قلعة دمشق')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة إلى خطة' }))
    await screen.findByLabelText('الخطة')

    await userEvent.click(screen.getByRole('button', { name: 'علامة فندق الياسمين' }))

    expect(screen.queryByLabelText('الخطة')).not.toBeInTheDocument()
  })

  it('asks guests to sign in instead of offering the button', async () => {
    mockApi(base)
    renderMap(makeAuth())
    await openMarker('قلعة دمشق')

    expect(screen.queryByRole('button', { name: 'إضافة إلى خطة' })).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('link', { name: 'سجّل الدخول لإضافته إلى خطة' }))

    expect(await screen.findByText('تسجيل الدخول')).toBeInTheDocument()
  })

  it.each([
    ['a provider', makeAuth({ user: makeUser({ role: 'provider' }) })],
    ['an admin', makeAuth({ user: makeUser({ role: 'admin' }) })],
    ['an unverified tourist', makeAuth({ user: makeUser({ email_verified: false }) })],
  ])('offers nothing to add for %s', async (_, auth) => {
    mockApi(base)
    renderMap(auth)
    await openMarker('قلعة دمشق')

    const card = screen.getByRole('heading', { name: 'قلعة دمشق', level: 2 }).closest('div')!
    expect(within(card).queryByRole('button', { name: 'إضافة إلى خطة' })).not.toBeInTheDocument()
    expect(within(card).queryByRole('link', { name: /سجّل الدخول/ })).not.toBeInTheDocument()
  })
})
