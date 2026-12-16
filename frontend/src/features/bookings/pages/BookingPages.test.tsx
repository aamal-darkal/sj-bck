import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { NewPlanPage, PlanPage } from '../../plans/pages/PlanPages'
import type { Plan } from '../../plans/types'
import type { Booking } from '../types'
import { BookingPage, MyBookingsPage } from './BookingPages'

const routes: RouteObject[] = [
  { path: '/bookings', element: <MyBookingsPage /> },
  { path: '/bookings/:bookingId', element: <BookingPage /> },
  { path: '/plans/new', element: <NewPlanPage /> },
  { path: '/plans/:planId', element: <PlanPage /> },
]

const auth = makeAuth({ user: makeUser() })

const booking: Booking = {
  id: 5,
  status: 'pending',
  service: { id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق بيت الورد', pricing_unit: 'per_night' },
  plan_item_id: 1,
  plan_id: 7,
  start_date: '2027-01-02',
  end_date: '2027-01-04',
  persons: 2,
  quoted_price: '80.00',
  external_reference: 'VBP-123',
  can_cancel: true,
  cancel_blocked_reason: null,
  history: [
    { from_status: null, to_status: 'sending', source: 'tourist', created_at: '2026-12-01T10:00:00+00:00' },
    { from_status: 'sending', to_status: 'pending', source: 'platform', created_at: '2026-12-01T10:00:02+00:00' },
  ],
  created_at: '2026-12-01T10:00:00+00:00',
}

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

afterEach(() => {
  vi.restoreAllMocks()
})

describe('my bookings', () => {
  it('lists bookings with their status', async () => {
    mockApi([{ url: '/bookings', body: { data: [booking, { ...booking, id: 6, status: 'confirmed' }], meta } }])
    renderRoutes(routes, { path: '/bookings', auth })

    expect(await screen.findAllByRole('link', { name: 'غرفة مزدوجة' })).toHaveLength(2)
    expect(screen.getByText('بانتظار تأكيد المزوّد')).toBeInTheDocument()
    expect(screen.getByText('مؤكّد')).toBeInTheDocument()
  })

  it('shows what the tourist answered to the provider\'s fields', async () => {
    mockApi([
      {
        url: '/bookings/5',
        body: {
          data: {
            ...booking,
            answers: [
              { key: 'room_type', label: 'نوع الغرفة', type: 'select', value: 'مزدوجة' },
              { key: 'wants_breakfast', label: 'إفطار', type: 'boolean', value: false },
            ],
          },
        },
      },
    ])
    renderRoutes(routes, { path: '/bookings/5', auth })

    expect(await screen.findByText('نوع الغرفة')).toBeInTheDocument()
    expect(screen.getByText('مزدوجة')).toBeInTheDocument()
    expect(screen.getByText('إفطار').nextElementSibling).toHaveTextContent('لا')
  })

  it('shows a booking with its history and cancels it after confirmation', async () => {
    vi.spyOn(window, 'confirm').mockReturnValue(true)
    const requests = mockApi([
      { url: '/bookings/5', body: { data: booking } },
      { method: 'POST', url: '/bookings/5/cancel', body: { data: { ...booking, status: 'cancel_requested', can_cancel: false, cancel_blocked_reason: 'طلب الإلغاء قيد المعالجة لدى المزوّد.' } } },
    ])
    renderRoutes(routes, { path: '/bookings/5', auth })

    expect(await screen.findByText('VBP-123')).toBeInTheDocument()
    const history = screen.getByRole('region', { name: 'سجل الحالة' })
    expect(within(history).getAllByRole('listitem')).toHaveLength(2)
    expect(within(history).getByText(/بانتظار تأكيد المزوّد \(المنصة\)/)).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'إلغاء الحجز' }))

    await waitFor(() => expect(requests.some((request) => request.url === '/bookings/5/cancel')).toBe(true))
    expect(await screen.findByText('طلب الإلغاء قيد المعالجة')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'إلغاء الحجز' })).not.toBeInTheDocument()
  })

  it('explains why a confirmed booking can no longer be cancelled', async () => {
    mockApi([
      {
        url: '/bookings/5',
        body: { data: { ...booking, status: 'confirmed', can_cancel: false, cancel_blocked_reason: 'لا يمكن إلغاء حجز مؤكد قبل أقل من 7 أيام من بدايته.' } },
      },
    ])
    renderRoutes(routes, { path: '/bookings/5', auth })

    expect(await screen.findByText('لا يمكن إلغاء حجز مؤكد قبل أقل من 7 أيام من بدايته.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'إلغاء الحجز' })).not.toBeInTheDocument()
  })

  it('tells the tourist when status checks stopped after the booking ended', async () => {
    mockApi([{ url: '/bookings/5', body: { data: { ...booking, polling_stopped: true } } }])
    renderRoutes(routes, { path: '/bookings/5', auth })

    expect(await screen.findByText(/فتوقفت المنصة عن متابعة حالته/)).toBeInTheDocument()
    expect(screen.getByText('بانتظار تأكيد المزوّد')).toBeInTheDocument()
  })

  it('does not warn while status checks continue', async () => {
    mockApi([{ url: '/bookings/5', body: { data: { ...booking, polling_stopped: false } } }])
    renderRoutes(routes, { path: '/bookings/5', auth })

    expect(await screen.findByText('VBP-123')).toBeInTheDocument()
    expect(screen.queryByText(/فتوقفت المنصة عن متابعة حالته/)).not.toBeInTheDocument()
  })

  it('tells the tourist when sending failed', async () => {
    mockApi([{ url: '/bookings/5', body: { data: { ...booking, status: 'failed', external_reference: null, can_cancel: false, cancel_blocked_reason: 'لا يمكن إلغاء هذا الحجز.' } } }])
    renderRoutes(routes, { path: '/bookings/5', auth })

    expect(await screen.findByText('تعذّر إرسال الطلب إلى المزوّد بعد عدة محاولات. يمكنك إرسال طلب جديد.')).toBeInTheDocument()
  })
})

describe('booking from a plan', () => {
  const plan: Plan = {
    id: 7,
    title: 'رحلة إلى دمشق',
    trip_type: 'tourism',
    start_date: '2027-01-02',
    duration_days: 3,
    travellers: 2,
    budget: null,
    transport_mode_id: null,
    transport_mode: null,
    start_latitude: null,
    start_longitude: null,
    cost_min: '80.00',
    cost_max: '80.00',
    commitments: [],
    items: [
      {
        id: 1,
        item_type: 'stay',
        day_no: 2,
        end_day_no: 3,
        sort_order: 0,
        start_time: '14:00',
        end_time: '12:00',
        place: null,
        service: { id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق بيت الورد', pricing_unit: 'per_night', price: '40.00', bookable: true },
        booking: null,
        distance_km_from_prev: null,
        transport_cost: null,
        item_cost: '40.00',
      },
      {
        id: 2,
        item_type: 'service',
        day_no: 1,
        end_day_no: null,
        sort_order: 0,
        start_time: '10:00',
        end_time: '11:00',
        place: null,
        service: { id: 10, name: 'جولة', provider_name: 'مرشد', pricing_unit: 'fixed', price: '20.00', bookable: false },
        booking: null,
        distance_km_from_prev: null,
        transport_cost: null,
        item_cost: '20.00',
      },
    ],
    cost: {
      items_cost: 60,
      anchor_cost: null,
      transport_km: 0,
      vehicles: null,
      transport_cost: null,
      cost_min: 60,
      cost_max: 60,
      budget: null,
      days: [
        { day_no: 1, date: '2027-01-02', legs: [] },
        { day_no: 2, date: '2027-01-03', legs: [] },
        { day_no: 3, date: '2027-01-04', legs: [] },
      ],
      warnings: [],
    },
  }

  const lookups = [
    { url: '/transport-modes', body: { data: [] } },
    { url: '/places', body: { data: [], meta } },
    { url: '/services', body: { data: [], meta } },
    { url: '/plans/7', body: { data: plan } },
  ]

  it('books a bookable stay with its nights and the plan travellers, then opens the booking', async () => {
    const requests = mockApi([...lookups, { method: 'POST', url: '/bookings', status: 202, body: { data: booking } }, { url: '/bookings/5', body: { data: booking } }])
    const { router } = renderRoutes(routes, { path: '/plans/7', auth })

    const dayTwo = await screen.findByRole('region', { name: 'اليوم 2' })
    expect(within(screen.getByRole('region', { name: 'اليوم 1' })).queryByRole('button', { name: 'احجز' })).not.toBeInTheDocument()
    await userEvent.click(within(dayTwo).getByRole('button', { name: 'احجز' }))

    const form = screen.getByRole('form', { name: 'طلب حجز' })
    expect(within(form).getByLabelText('من تاريخ')).toHaveValue('2027-01-03')
    expect(within(form).getByLabelText('إلى تاريخ')).toHaveValue('2027-01-04')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال طلب الحجز' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/bookings/5'))
    expect(requests.find((request) => request.method === 'POST' && request.url === '/bookings')?.data).toEqual({
      service_id: 9,
      plan_item_id: 1,
      start_date: '2027-01-03',
      end_date: '2027-01-04',
      persons: 2,
    })
  })

  it('shows the anchor-first rule from the server on the form', async () => {
    mockApi([
      ...lookups,
      { method: 'POST', url: '/bookings', status: 422, body: { errors: { service_id: ['احجز الخدمة الأساسية «جلسات العلاج» وانتظر تأكيدها قبل حجز بقية خدمات الخطة.'] } } },
    ])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(within(await screen.findByRole('region', { name: 'اليوم 2' })).getByRole('button', { name: 'احجز' }))
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))

    expect(await screen.findByText('احجز الخدمة الأساسية «جلسات العلاج» وانتظر تأكيدها قبل حجز بقية خدمات الخطة.')).toBeInTheDocument()
  })

  it('links a booked item to its booking instead of offering to book it again', async () => {
    mockApi([...lookups.slice(0, 3), { url: '/plans/7', body: { data: { ...plan, items: [{ ...plan.items![0], booking: { id: 5, status: 'confirmed' } }] } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    const dayTwo = await screen.findByRole('region', { name: 'اليوم 2' })
    expect(within(dayTwo).getByRole('link', { name: 'مؤكّد' })).toHaveAttribute('href', '/bookings/5')
    expect(within(dayTwo).queryByRole('button', { name: 'احجز' })).not.toBeInTheDocument()
  })
})
