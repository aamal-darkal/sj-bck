import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { GroupTrip, GroupTripRegistration } from '../types'
import { GroupTripPage, GroupTripsPage, MyGroupTripsPage } from './GroupTripPages'

const routes: RouteObject[] = [
  { path: '/group-trips', element: <GroupTripsPage /> },
  { path: '/group-trips/:tripId', element: <GroupTripPage /> },
  { path: '/my-group-trips', element: <MyGroupTripsPage /> },
]

const tourist = makeAuth({ user: makeUser() })

const trip: GroupTrip = {
  id: 4,
  title: 'رحلة تدمر',
  program: 'يوم كامل في المدينة الأثرية.',
  start_date: '2027-02-10',
  end_date: '2027-02-11',
  price: '45.00',
  capacity: 20,
  registered_persons: 8,
  seats_left: 12,
  status: 'open',
  has_started: false,
  cancelled_at: null,
  cancellation_reason: null,
  provider: { id: 2, business_name: 'مكتب الشام' },
}

const registration: GroupTripRegistration = {
  id: 9,
  trip_id: 4,
  persons: 2,
  price_per_person: '45.00',
  total_price: '90.00',
  status: 'registered',
  registered_at: '2027-01-01T10:00:00+00:00',
  trip,
}

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 3 }

afterEach(() => {
  vi.restoreAllMocks()
})

describe('group trips list', () => {
  it('lists open, full and closed trips and filters by status', async () => {
    const requests = mockApi([
      {
        url: '/group-trips',
        body: {
          data: [trip, { ...trip, id: 5, title: 'رحلة ممتلئة', status: 'full', seats_left: 0 }, { ...trip, id: 6, title: 'رحلة مغلقة', status: 'closed' }],
          meta,
        },
      },
    ])
    renderRoutes(routes, { path: '/group-trips' })

    expect(await screen.findByRole('link', { name: 'رحلة تدمر' })).toBeInTheDocument()
    expect(screen.getByText('مكتملة', { selector: 'span' })).toBeInTheDocument()
    expect(screen.getByText('التسجيل مغلق', { selector: 'span' })).toBeInTheDocument()

    await userEvent.selectOptions(screen.getByLabelText('الحالة'), 'full')
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    await waitFor(() => expect(requests.some((request) => (request.params as { status?: string }).status === 'full')).toBe(true))
  })
})

describe('group trip photos', () => {
  const images = [1, 2].map((id) => ({
    id,
    url: `http://x/${id}.jpg`,
    author: id === 1 ? 'Bernard Gagnon' : null,
    license: id === 1 ? 'CC BY-SA 3.0' : null,
    license_url: null,
    source_url: null,
    sort_order: id,
  }))

  it('shows the first photo on the card', async () => {
    mockApi([{ url: '/group-trips', body: { data: [{ ...trip, images }], meta } }])
    const { container } = renderRoutes(routes, { path: '/group-trips' })
    await screen.findByRole('link', { name: 'رحلة تدمر' })

    expect(container.querySelector('article img')).toHaveAttribute('src', 'http://x/1.jpg')
    expect(screen.getByText('محجوز 8 من 20 مقعد')).toBeInTheDocument()
  })

  it('shows every photo on the trip page, with a credit only where there is one', async () => {
    mockApi([{ url: '/group-trips/4', body: { data: { ...trip, images } } }])
    renderRoutes(routes, { path: '/group-trips/4' })

    expect(await screen.findByRole('img', { name: 'رحلة تدمر — صورة 1' })).toHaveAttribute('src', 'http://x/1.jpg')
    expect(screen.getByText(/Bernard Gagnon/)).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'عرض الصورة 2' }))
    expect(screen.getByRole('img', { name: 'رحلة تدمر — صورة 2' })).toHaveAttribute('src', 'http://x/2.jpg')
    expect(screen.queryByText(/Bernard Gagnon/)).not.toBeInTheDocument()
  })
})

describe('group trips date filter', () => {
  it('sends the chosen dates, and none while they are empty', async () => {
    const requests = mockApi([{ url: '/group-trips', body: { data: [trip], meta } }])
    renderRoutes(routes, { path: '/group-trips' })
    await screen.findByRole('link', { name: 'رحلة تدمر' })
    expect(requests[0].params).toEqual({ page: 1 })

    await userEvent.type(screen.getByLabelText('من تاريخ'), '2027-02-01')
    await userEvent.type(screen.getByLabelText('إلى تاريخ'), '2027-02-28')
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    await waitFor(() => expect(requests.at(-1)?.params).toEqual({ page: 1, from: '2027-02-01', to: '2027-02-28' }))
  })
})

describe('group trip page', () => {
  it('lets a tourist register with a number of persons', async () => {
    const requests = mockApi([
      { url: '/group-trips/4', body: { data: trip } },
      { url: '/group-trips/4/my-registration', body: { data: null } },
      { method: 'PUT', url: '/group-trips/4/my-registration', body: { data: registration } },
    ])
    renderRoutes(routes, { path: '/group-trips/4', auth: tourist })

    expect(await screen.findByText('يوم كامل في المدينة الأثرية.')).toBeInTheDocument()
    const persons = await screen.findByLabelText('عدد الأشخاص')
    await userEvent.clear(persons)
    await userEvent.type(persons, '2')
    await userEvent.click(screen.getByRole('button', { name: 'تسجيل' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ persons: 2 }))
  })

  it('lets a tourist complain about the office', async () => {
    const requests = mockApi([
      { url: '/group-trips/4', body: { data: trip } },
      { url: '/group-trips/4/my-registration', body: { data: null } },
      { url: '/complaint-reasons', body: { data: [{ id: 1, label: 'سوء تعامل' }] } },
      { method: 'POST', url: '/complaints', status: 201, body: { data: {} } },
    ])
    renderRoutes(routes, { path: '/group-trips/4', auth: tourist })

    await userEvent.click(await screen.findByRole('button', { name: 'تقديم شكوى' }))
    const form = screen.getByRole('form', { name: 'تقديم شكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('سبب الشكوى'), await within(form).findByRole('option', { name: 'سوء تعامل' }))
    await userEvent.type(within(form).getByLabelText('نص الشكوى'), 'تأخر الانطلاق.')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال الشكوى' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'POST')?.data).toEqual({ provider_id: 2, reason_id: 1, text: 'تأخر الانطلاق.' }))
  })

  it('shows the registration with its total and cancels it after confirmation', async () => {
    const requests = mockApi([
      { url: '/group-trips/4', body: { data: trip } },
      { url: '/group-trips/4/my-registration', body: { data: registration } },
      { method: 'DELETE', url: '/group-trips/4/my-registration', body: { data: { ...registration, status: 'cancelled' } } },
    ])
    renderRoutes(routes, { path: '/group-trips/4', auth: tourist })

    expect(await screen.findByText(/مسجّل: 2 أشخاص × 45.00 \$ = 90.00 \$/)).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إلغاء التسجيل' }))
    await acceptConfirm()

    await waitFor(() => expect(requests.some((request) => request.method === 'DELETE')).toBe(true))
  })

  it('offers no registration on a full trip, and asks guests to sign in', async () => {
    mockApi([
      { url: '/group-trips/4', body: { data: { ...trip, status: 'full', seats_left: 0 } } },
      { url: '/group-trips/4/my-registration', body: { data: null } },
    ])
    const { unmount } = renderRoutes(routes, { path: '/group-trips/4', auth: tourist })

    expect(await screen.findByText('التسجيل غير متاح حالياً في هذه الرحلة.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'تسجيل' })).not.toBeInTheDocument()
    unmount()

    renderRoutes(routes, { path: '/group-trips/4' })
    expect(await screen.findByRole('link', { name: 'سجّل الدخول' })).toBeInTheDocument()
  })

  it('shows the reason when the office cancelled the trip', async () => {
    mockApi([
      { url: '/group-trips/4', body: { data: { ...trip, status: 'cancelled', cancellation_reason: 'ظروف طارئة' } } },
      { url: '/group-trips/4/my-registration', body: { data: null } },
    ])
    renderRoutes(routes, { path: '/group-trips/4', auth: tourist })

    expect(await screen.findByText(/ظروف طارئة/)).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'تسجيل' })).not.toBeInTheDocument()
  })
})

describe('my group trips', () => {
  it('lists the tourist registrations with their totals', async () => {
    mockApi([{ url: '/group-trip-registrations', body: { data: [registration] } }])
    renderRoutes(routes, { path: '/my-group-trips', auth: tourist })

    expect(await screen.findByRole('link', { name: 'رحلة تدمر' })).toBeInTheDocument()
    expect(screen.getByText('90.00 $')).toBeInTheDocument()
  })

  it('separates ended trips from the ones still to come', async () => {
    const withTrip = (id: number, changes: Partial<GroupTrip>) => ({ ...registration, id, trip_id: id, trip: { ...trip, id, ...changes } })
    mockApi([
      {
        url: '/group-trip-registrations',
        body: {
          data: [
            withTrip(1, { title: 'رحلة قديمة', start_date: '2020-01-01', end_date: '2020-01-02', status: 'closed', has_started: true }),
            withTrip(2, { title: 'رحلة أحدث', start_date: '2021-01-01', end_date: '2021-01-02', status: 'closed', has_started: true }),
            withTrip(3, { title: 'رحلة جارية', start_date: '2020-01-01', end_date: '2999-01-01', status: 'closed', has_started: true }),
            withTrip(4, { title: 'رحلة قادمة', start_date: '2999-02-01', end_date: '2999-02-02' }),
          ],
        },
      },
    ])
    renderRoutes(routes, { path: '/my-group-trips', auth: tourist })

    await screen.findByRole('heading', { name: 'الرحلات القادمة' })
    const [upcoming, past] = screen.getAllByRole('table')
    const titles = (table: HTMLElement) => within(table).getAllByRole('link').map((link) => link.textContent)

    expect(titles(upcoming)).toEqual(['رحلة جارية', 'رحلة قادمة'])
    expect(within(upcoming).getByText('جارية الآن')).toBeInTheDocument()
    expect(titles(past)).toEqual(['رحلة أحدث', 'رحلة قديمة'])
    expect(within(past).getAllByText('منتهية')).toHaveLength(2)
  })
})
