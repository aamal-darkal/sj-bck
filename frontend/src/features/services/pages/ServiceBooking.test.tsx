import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { ServiceDetail } from '../types'
import { ServiceDetailPage } from './ServiceDetailPage'

const routes: RouteObject[] = [
  { path: '/services/:serviceId', element: <ServiceDetailPage /> },
  { path: '/bookings/:bookingId', element: <p>صفحة الحجز</p> },
]

const room: ServiceDetail = {
  id: 9,
  name: 'غرفة مزدوجة',
  provider_name: 'فندق الياسمين',
  price: '40.00',
  pricing_unit: 'per_night',
  estimated_duration_minutes: null,
  avg_rating: null,
  ratings_count: 0,
  bookable: true,
}

const ratings = { url: '/services/9/ratings', body: { data: [], meta: { current_page: 1, last_page: 1, per_page: 20, total: 0 } } }

afterEach(() => {
  vi.restoreAllMocks()
})

describe('booking from the service page', () => {
  it('sends the dates and people with a request for a new plan, then opens the booking', async () => {
    const requests = mockApi([{ url: '/services/9', body: { data: room } }, ratings, { method: 'POST', url: '/bookings', status: 202, body: { data: { id: 5 } } }, { url: '/bookings/5', body: { data: { id: 5 } } }])
    const { router } = renderRoutes(routes, { path: '/services/9', auth: makeAuth({ user: makeUser() }) })

    await userEvent.click(await screen.findByRole('button', { name: 'احجز هذه الخدمة' }))
    const form = screen.getByRole('form', { name: 'طلب حجز' })
    await userEvent.type(within(form).getByLabelText('من تاريخ'), '2027-02-01')
    await userEvent.type(within(form).getByLabelText('إلى تاريخ'), '2027-02-03')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال طلب الحجز' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/bookings/5'))
    expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
      service_id: 9,
      plan_item_id: null,
      create_plan: true,
      start_date: '2027-02-01',
      end_date: '2027-02-03',
      persons: 1,
    })
  })

  it('draws the fields the provider asks for, enforces the required ones and sends the answers', async () => {
    const fields = [
      { key: 'room_type', label: 'نوع الغرفة', type: 'select', required: true, options: ['مفردة', 'مزدوجة'] },
      { key: 'guests_age', label: 'عمر أصغر ضيف', type: 'number', required: false },
      { key: 'wants_breakfast', label: 'إفطار', type: 'boolean', required: true },
      { key: 'notes', label: 'ملاحظات', type: 'text', required: false },
    ]
    const requests = mockApi([
      { url: '/services/9', body: { data: { ...room, booking_fields: fields } } },
      ratings,
      { method: 'POST', url: '/bookings', status: 202, body: { data: { id: 5 } } },
      { url: '/bookings/5', body: { data: { id: 5 } } },
    ])
    const { router } = renderRoutes(routes, { path: '/services/9', auth: makeAuth({ user: makeUser() }) })

    await userEvent.click(await screen.findByRole('button', { name: 'احجز هذه الخدمة' }))
    const form = screen.getByRole('form', { name: 'طلب حجز' })
    await userEvent.type(within(form).getByLabelText('من تاريخ'), '2027-02-01')
    await userEvent.type(within(form).getByLabelText('إلى تاريخ'), '2027-02-03')
    expect(within(form).getByLabelText('عمر أصغر ضيف (اختياري)')).toBeInTheDocument()

    await userEvent.click(within(form).getByRole('button', { name: 'إرسال طلب الحجز' }))
    expect(await within(form).findByText('هذا الحقل مطلوب.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)

    await userEvent.selectOptions(within(form).getByLabelText('نوع الغرفة'), 'مزدوجة')
    await userEvent.type(within(form).getByLabelText('عمر أصغر ضيف (اختياري)'), '7')
    await userEvent.click(within(form).getByLabelText('إفطار'))
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال طلب الحجز' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/bookings/5'))
    const sent = requests.find((request) => request.method === 'POST')?.data as { answers: Record<string, unknown> }
    expect(sent.answers).toEqual({ room_type: 'مزدوجة', guests_age: '7', wants_breakfast: true })
  })

  it('shows a server error on the field it belongs to', async () => {
    const fields = [{ key: 'room_type', label: 'نوع الغرفة', type: 'text', required: false }]
    mockApi([
      { url: '/services/9', body: { data: { ...room, booking_fields: fields } } },
      ratings,
      { method: 'POST', url: '/bookings', status: 422, body: { message: 'x', errors: { 'answers.room_type': ['نوع الغرفة غير صالح.'] } } },
    ])
    renderRoutes(routes, { path: '/services/9', auth: makeAuth({ user: makeUser() }) })

    await userEvent.click(await screen.findByRole('button', { name: 'احجز هذه الخدمة' }))
    const form = screen.getByRole('form', { name: 'طلب حجز' })
    await userEvent.type(within(form).getByLabelText('من تاريخ'), '2027-02-01')
    await userEvent.type(within(form).getByLabelText('إلى تاريخ'), '2027-02-03')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال طلب الحجز' }))

    expect(await within(form).findByText('نوع الغرفة غير صالح.')).toBeInTheDocument()
  })

  it('is offered only to a verified tourist and only for services linked to a booking system', async () => {
    mockApi([{ url: '/services/9', body: { data: room } }, ratings])
    renderRoutes(routes, { path: '/services/9' })
    await screen.findByRole('heading', { name: 'غرفة مزدوجة' })
    expect(screen.queryByRole('button', { name: 'احجز هذه الخدمة' })).not.toBeInTheDocument()

    mockApi([{ url: '/services/9', body: { data: { ...room, bookable: false } } }, ratings])
    renderRoutes(routes, { path: '/services/9', auth: makeAuth({ user: makeUser() }) })
    await waitFor(() => expect(screen.getAllByRole('heading', { name: 'غرفة مزدوجة' }).length).toBeGreaterThan(0))
    expect(screen.queryByRole('button', { name: 'احجز هذه الخدمة' })).not.toBeInTheDocument()
  })
})
