import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Booking } from '../../bookings/types'
import type { GroupTrip } from '../../group-trips/types'
import { EditGroupTripPage, NewGroupTripPage, OfficeGroupTripPage, OfficeGroupTripsPage } from './OfficeGroupTripPages'

const routes: RouteObject[] = [
  { path: '/provider/group-trips', element: <OfficeGroupTripsPage /> },
  { path: '/provider/group-trips/new', element: <NewGroupTripPage /> },
  { path: '/provider/group-trips/:tripId', element: <OfficeGroupTripPage /> },
  { path: '/provider/group-trips/:tripId/edit', element: <EditGroupTripPage /> },
]

const office = makeAuth({ user: makeUser({ role: 'provider' }) })

const trip: GroupTrip = {
  id: 4,
  title: 'رحلة تدمر',
  program: 'يوم كامل في المدينة الأثرية.',
  start_date: '2027-02-10',
  end_date: '2027-02-12',
  price: '45.00',
  capacity: 20,
  registered_persons: 8,
  seats_left: 12,
  status: 'open',
  has_started: false,
  cancelled_at: null,
  cancellation_reason: null,
}

const booking: Booking = {
  id: 70,
  status: 'pending',
  group_trip_id: 4,
  service: { id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق بيت الورد', pricing_unit: 'per_night' },
  plan_item_id: null,
  start_date: '2027-02-10',
  end_date: '2027-02-12',
  persons: 30,
  quoted_price: '80.00',
  external_reference: 'VBP-1',
  can_cancel: true,
  cancel_blocked_reason: null,
  created_at: '2027-01-01T10:00:00+00:00',
}

const registrant = {
  id: 1,
  name: 'ليلى حسن',
  email: 'laila@example.com',
  phone: '+963 99 222 2222',
  persons: 2,
  price_per_person: '45.00',
  total_price: '90.00',
  registered_at: '2027-01-01T10:00:00+00:00',
}

afterEach(() => {
  vi.restoreAllMocks()
})

function detailRoutes(extra: { url: string; method?: string; body?: unknown; status?: number }[] = []) {
  return mockApi([
    { url: '/provider/group-trips/4', body: { data: trip } },
    { url: '/provider/group-trips/4/registrations', body: { data: [registrant] } },
    { url: '/provider/group-trips/4/bookings', body: { data: [booking] } },
    ...extra,
  ])
}

describe('office trips', () => {
  it('lists the trips with registered persons and status', async () => {
    mockApi([{ url: '/provider/group-trips', body: { data: [trip] } }])
    renderRoutes(routes, { path: '/provider/group-trips', auth: office })

    expect(await screen.findByRole('link', { name: 'رحلة تدمر' })).toBeInTheDocument()
    expect(screen.getByText('8 / 20')).toBeInTheDocument()
    expect(screen.getByText('التسجيل مفتوح')).toBeInTheDocument()
  })

  it('publishes a new trip', async () => {
    const requests = mockApi([{ method: 'POST', url: '/provider/group-trips', body: { data: trip } }, ...[{ url: '/provider/group-trips/4', body: { data: trip } }]])
    renderRoutes(routes, { path: '/provider/group-trips/new', auth: office })

    await userEvent.type(screen.getByLabelText('عنوان الرحلة'), 'رحلة تدمر')
    await userEvent.type(screen.getByLabelText('البرنامج'), 'يوم كامل')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-02-10')
    await userEvent.type(screen.getByLabelText('تاريخ النهاية'), '2027-02-12')
    await userEvent.type(screen.getByLabelText('السعر للشخص (دولار)'), '45')
    await userEvent.type(screen.getByLabelText('عدد المقاعد'), '20')
    await userEvent.click(screen.getByRole('button', { name: 'نشر الرحلة' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
        title: 'رحلة تدمر',
        program: 'يوم كامل',
        start_date: '2027-02-10',
        end_date: '2027-02-12',
        price: 45,
        capacity: 20,
      }),
    )
  })

  it('validates the form before sending', async () => {
    const requests = mockApi([])
    renderRoutes(routes, { path: '/provider/group-trips/new', auth: office })

    await userEvent.click(screen.getByRole('button', { name: 'نشر الرحلة' }))

    expect(await screen.findByText('عنوان الرحلة مطلوب.')).toBeInTheDocument()
    expect(requests.filter((request) => request.method === 'POST')).toHaveLength(0)
  })
})

describe('office trip page', () => {
  it('shows the registrants with their contact details and the trip bookings', async () => {
    detailRoutes()
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    const registrants = await screen.findByRole('region', { name: 'المسجلون' })
    expect(await within(registrants).findByText('ليلى حسن')).toBeInTheDocument()
    expect(within(registrants).getByText('+963 99 222 2222')).toBeInTheDocument()
    expect(within(registrants).getByText('laila@example.com')).toBeInTheDocument()

    const bookings = screen.getByRole('region', { name: 'حجوزات الرحلة' })
    expect(await within(bookings).findByText('غرفة مزدوجة')).toBeInTheDocument()
    expect(within(bookings).getByText('بانتظار تأكيد المزوّد')).toBeInTheDocument()
  })

  it('closes registration, and shows the refusal when a trip with active bookings is cancelled', async () => {
    const requests = detailRoutes([
      { method: 'PATCH', url: '/provider/group-trips/4/status', body: { data: { ...trip, status: 'closed' } } },
      { method: 'POST', url: '/provider/group-trips/4/cancel', status: 409, body: { message: 'لا يمكن إلغاء رحلة لها حجوزات فعالة. يمكنك إغلاق التسجيل فقط.' } },
    ])
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    await userEvent.click(await screen.findByRole('button', { name: 'إغلاق التسجيل' }))
    await waitFor(() => expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ status: 'closed' }))

    await userEvent.click(screen.getByRole('button', { name: 'إلغاء الرحلة' }))
    await userEvent.type(screen.getByLabelText('سبب الإلغاء'), 'ظروف')
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد إلغاء الرحلة' }))

    expect(await screen.findByText('لا يمكن إلغاء رحلة لها حجوزات فعالة. يمكنك إغلاق التسجيل فقط.')).toBeInTheDocument()
  })

  it('books a service for the trip and warns that per-night prices ignore the number of persons', async () => {
    const requests = detailRoutes([
      { url: '/services', body: { data: [{ id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق بيت الورد', price: '40.00', pricing_unit: 'per_night' }], meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 } } },
      { method: 'POST', url: '/provider/group-trips/4/bookings', body: { data: booking } },
    ])
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    await userEvent.click(await screen.findByRole('button', { name: 'حجز خدمة للرحلة' }))
    expect(screen.getByText(/يتجاهل سعر الخدمات المحسوبة «لليلة» عدد الأشخاص/)).toBeInTheDocument()
    expect(requests.find((request) => request.url === '/services')?.params).toMatchObject({ bookable: 1 })

    await userEvent.selectOptions(await screen.findByLabelText('الخدمة'), '9')
    const persons = screen.getByLabelText('عدد الأشخاص')
    await userEvent.clear(persons)
    await userEvent.type(persons, '30')
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'POST')?.data).toEqual({ service_id: 9, start_date: '2027-02-10', end_date: '2027-02-12', persons: 30 }),
    )
  })

  it('asks for the fields of the chosen service and sends the answers', async () => {
    const fields = [{ key: 'group_name', label: 'اسم المجموعة', type: 'text', required: true }]
    const requests = detailRoutes([
      {
        url: '/services',
        body: {
          data: [
            { id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق بيت الورد', price: '40.00', pricing_unit: 'per_night', booking_fields: fields },
            { id: 10, name: 'جناح', provider_name: 'فندق بيت الورد', price: '90.00', pricing_unit: 'per_night' },
          ],
          meta: { current_page: 1, last_page: 1, per_page: 20, total: 2 },
        },
      },
      { method: 'POST', url: '/provider/group-trips/4/bookings', body: { data: booking } },
    ])
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    await userEvent.click(await screen.findByRole('button', { name: 'حجز خدمة للرحلة' }))
    await userEvent.selectOptions(await screen.findByLabelText('الخدمة'), '10')
    expect(screen.queryByLabelText('اسم المجموعة')).not.toBeInTheDocument()

    await userEvent.selectOptions(screen.getByLabelText('الخدمة'), '9')
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))
    expect(await screen.findByText('هذا الحقل مطلوب.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)

    await userEvent.type(screen.getByLabelText('اسم المجموعة'), 'رحلة الربيع')
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ service_id: 9, answers: { group_name: 'رحلة الربيع' } }))
  })

  it('shows the server message when the dates fall outside the trip', async () => {
    detailRoutes([
      { url: '/services', body: { data: [{ id: 9, name: 'غرفة مزدوجة', price: '40.00', pricing_unit: 'per_night' }], meta: {} } },
      {
        method: 'POST',
        url: '/provider/group-trips/4/bookings',
        status: 422,
        body: { message: 'x', errors: { start_date: ['يجب أن يقع الحجز ضمن تواريخ الرحلة (2027-02-10 إلى 2027-02-12).'] } },
      },
    ])
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    await userEvent.click(await screen.findByRole('button', { name: 'حجز خدمة للرحلة' }))
    await userEvent.selectOptions(await screen.findByLabelText('الخدمة'), '9')
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))

    expect(await screen.findByText(/يجب أن يقع الحجز ضمن تواريخ الرحلة/)).toBeInTheDocument()
  })

  it('cancels a booking after confirmation', async () => {
    const requests = detailRoutes([{ method: 'POST', url: '/provider/group-trips/4/bookings/70/cancel', body: { data: { ...booking, status: 'cancel_requested' } } }])
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    const bookings = await screen.findByRole('region', { name: 'حجوزات الرحلة' })
    await userEvent.click(await within(bookings).findByRole('button', { name: 'إلغاء' }))
    await acceptConfirm()

    await waitFor(() => expect(requests.some((request) => request.url === '/provider/group-trips/4/bookings/70/cancel')).toBe(true))
  })
})

describe('trip photos', () => {
  const images = [
    { id: 1, url: 'http://x/1.jpg', author: null, license: null, license_url: null, source_url: null, sort_order: 0 },
    { id: 2, url: 'http://x/2.jpg', author: null, license: null, license_url: null, source_url: null, sort_order: 1 },
  ]
  const photo = (name: string, type = 'image/jpeg') => new File(['bytes'], name, { type })
  const reads = [
    { url: '/provider/group-trips/4', body: { data: { ...trip, images } } },
    { url: '/provider/group-trips/4/registrations', body: { data: [] } },
    { url: '/provider/group-trips/4/bookings', body: { data: [] } },
  ]

  it('uploads several photos and saves a new order', async () => {
    const requests = mockApi([
      ...reads,
      { method: 'POST', url: '/provider/group-trips/4/images', body: { data: trip } },
      { method: 'PUT', url: '/provider/group-trips/4/images/order', body: { data: trip } },
    ])
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    await userEvent.upload(await screen.findByLabelText('إضافة صور'), [photo('a.jpg'), photo('b.jpg')])
    await waitFor(() => expect(requests.filter((request) => request.method === 'POST')).toHaveLength(2))

    await userEvent.click(screen.getByRole('button', { name: 'نقل الصورة 2 للأمام' }))
    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ image_ids: [2, 1] }))
  })

  it('refuses an unsupported file before uploading', async () => {
    const requests = mockApi(reads)
    renderRoutes(routes, { path: '/provider/group-trips/4', auth: office })

    await userEvent.upload(await screen.findByLabelText('إضافة صور'), [photo('a.jpg'), photo('b.gif', 'image/gif')], { applyAccept: false })

    expect(await screen.findByText('يجب أن تكون الصورة بصيغة JPG أو PNG أو WebP.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })
})
