import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { mockApi, renderRoutes } from '../../../test/render'
import { BookingRecordsPage, GroupTripRecordsPage, PlanRecordsPage, ServiceRecordsPage } from './RecordPages'

const routes: RouteObject[] = [
  { path: '/admin/all-bookings', element: <BookingRecordsPage /> },
  { path: '/admin/plans', element: <PlanRecordsPage /> },
  { path: '/admin/services', element: <ServiceRecordsPage /> },
  { path: '/admin/group-trips', element: <GroupTripRecordsPage /> },
]

const meta = { current_page: 1, last_page: 1, per_page: 10, total: 1 }

describe('admin lists', () => {
  it('opens the bookings already filtered by the link, and keeps a changed filter in the URL', async () => {
    const booking = {
      id: 5,
      status: 'confirmed',
      service: { id: 9, name: 'غرفة مزدوجة' },
      provider: { id: 2, name: 'فندق الياسمين' },
      customer: { name: 'سارة أحمد', email: 'sara@example.com' },
      start_date: '2027-01-02',
      end_date: '2027-01-04',
      persons: 2,
      quoted_price: '80.00',
      created_at: '2026-12-20T10:00:00+00:00',
    }
    const requests = mockApi([{ url: '/admin/bookings', body: { data: [booking], meta } }])
    const { router } = renderRoutes(routes, { path: '/admin/all-bookings?status=confirmed&days=30' })

    expect(await screen.findByRole('cell', { name: 'غرفة مزدوجة' })).toBeInTheDocument()
    expect(requests[0].params).toEqual({ status: 'confirmed', days: '30', page: 1 })
    expect(screen.getByLabelText('الحالة')).toHaveValue('confirmed')

    await userEvent.selectOptions(screen.getByLabelText('الحالة'), 'cancelled')

    await waitFor(() => expect(requests.at(-1)?.params).toMatchObject({ status: 'cancelled', days: '30' }))
    expect(router.state.location.search).toBe('?status=cancelled&days=30')
  })

  it('lists the plans of one trip type with their owner', async () => {
    const plan = { id: 7, owner: { name: 'سارة أحمد', email: 'sara@example.com' }, trip_type: 'medical', start_date: '2027-01-02', duration_days: 3, travellers: 1, items_count: 4, bookings_count: 2, created_at: '2026-12-20T10:00:00+00:00' }
    const requests = mockApi([{ url: '/admin/plans', body: { data: [plan], meta } }])
    renderRoutes(routes, { path: '/admin/plans?trip_type=medical' })

    expect(await screen.findByRole('cell', { name: 'سارة أحمد' })).toBeInTheDocument()
    expect(screen.getByRole('cell', { name: 'علاجية' })).toBeInTheDocument()
    expect(requests[0].params).toMatchObject({ trip_type: 'medical' })
  })

  it('links a visible service to its page, but not a hidden one', async () => {
    const service = { id: 9, name: 'غرفة مزدوجة', template_name: 'غرفة فندقية', provider_name: 'فندق الياسمين', governorate_name: 'دمشق', price: '40.00', pricing_unit: 'per_night', avg_rating: null, ratings_count: 0, is_visible: true }
    mockApi([{ url: '/admin/services', body: { data: [service, { ...service, id: 10, name: 'جناح', is_visible: false }], meta } }])
    renderRoutes(routes, { path: '/admin/services' })

    expect(await screen.findByRole('link', { name: 'غرفة مزدوجة' })).toHaveAttribute('href', '/services/9')
    expect(screen.queryByRole('link', { name: 'جناح' })).not.toBeInTheDocument()
  })

  it('shows the group trips with their seats, and says when there are none', async () => {
    const trip = { id: 4, title: 'رحلة إلى تدمر', start_date: '2027-01-02', end_date: '2027-01-03', price: '45.00', capacity: 20, registered_persons: 6, status: 'open', provider: { id: 3, business_name: 'مكتب الشام' } }
    mockApi([{ url: '/admin/group-trips', body: { data: [trip], meta } }])
    const { unmount } = renderRoutes(routes, { path: '/admin/group-trips' })

    expect(await screen.findByRole('cell', { name: '6 من 20' })).toBeInTheDocument()
    unmount()

    mockApi([{ url: '/admin/group-trips', body: { data: [], meta } }])
    renderRoutes(routes, { path: '/admin/group-trips?status=cancelled' })

    expect(await screen.findByText('لا توجد نتائج.')).toBeInTheDocument()
  })
})
