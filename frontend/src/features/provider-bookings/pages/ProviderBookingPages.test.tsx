import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Booking } from '../../bookings/types'
import { ProviderBookingPage, ProviderBookingsPage } from './ProviderBookingPages'

const routes: RouteObject[] = [
  { path: '/provider/bookings', element: <ProviderBookingsPage /> },
  { path: '/provider/bookings/:bookingId', element: <ProviderBookingPage /> },
]

const auth = makeAuth({ user: makeUser({ role: 'provider' }) })

const booking: Booking = {
  id: 5,
  status: 'pending',
  service: { id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق بيت الورد', pricing_unit: 'per_night' },
  plan_item_id: null,
  start_date: '2027-01-02',
  end_date: '2027-01-04',
  persons: 2,
  quoted_price: '80.00',
  external_reference: 'VBP-123',
  can_cancel: true,
  cancel_blocked_reason: null,
  customer: { name: 'سارة الأحمد', email: 'sara@example.com' },
  history: [{ from_status: null, to_status: 'sending', source: 'tourist', created_at: '2026-12-01T10:00:00+00:00' }],
  created_at: '2026-12-01T10:00:00+00:00',
}

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

describe('provider bookings', () => {
  it('lists bookings of the provider services and filters them by status', async () => {
    const requests = mockApi([{ url: '/provider/bookings', body: { data: [booking], meta } }])
    renderRoutes(routes, { path: '/provider/bookings', auth })

    expect(await screen.findByRole('link', { name: 'غرفة مزدوجة' })).toBeInTheDocument()
    expect(screen.getByText('سارة الأحمد')).toBeInTheDocument()
    expect(screen.getByText('VBP-123')).toBeInTheDocument()

    await userEvent.selectOptions(screen.getByLabelText('الحالة'), 'confirmed')

    await waitFor(() => expect(requests.some((request) => (request.params as { status?: string })?.status === 'confirmed')).toBe(true))
  })

  it('reads the status filter from the URL and writes it back when it changes', async () => {
    const requests = mockApi([{ url: '/provider/bookings', body: { data: [booking], meta } }])
    const { router } = renderRoutes(routes, { path: '/provider/bookings?status=pending', auth })

    expect(await screen.findByRole('link', { name: 'غرفة مزدوجة' })).toBeInTheDocument()
    expect((requests[0].params as { status?: string }).status).toBe('pending')
    expect(screen.getByLabelText('الحالة')).toHaveValue('pending')

    await userEvent.selectOptions(screen.getByLabelText('الحالة'), 'confirmed')

    await waitFor(() => expect(router.state.location.search).toBe('?status=confirmed'))

    await userEvent.selectOptions(screen.getByLabelText('الحالة'), '')

    await waitFor(() => expect(router.state.location.search).toBe(''))
  })

  it('ignores an unknown status in the URL', async () => {
    const requests = mockApi([{ url: '/provider/bookings', body: { data: [booking], meta } }])
    renderRoutes(routes, { path: '/provider/bookings?status=oops', auth })

    expect(await screen.findByRole('link', { name: 'غرفة مزدوجة' })).toBeInTheDocument()
    expect((requests[0].params as { status?: string }).status).toBeUndefined()
  })

  it('shows a booking read-only, with the tourist and the history', async () => {
    mockApi([{ url: '/provider/bookings/5', body: { data: booking } }])
    renderRoutes(routes, { path: '/provider/bookings/5', auth })

    expect(await screen.findByText('سارة الأحمد — sara@example.com')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'سجل الحالة' })).toBeInTheDocument()
    expect(screen.queryByRole('button')).not.toBeInTheDocument()
  })
})
