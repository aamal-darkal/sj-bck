import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { AttentionBooking } from '../types'
import { AdminBookingsPage } from './AdminBookingsPage'

const routes: RouteObject[] = [{ path: '/admin/bookings', element: <AdminBookingsPage /> }]

const auth = makeAuth({ user: makeUser({ role: 'admin' }) })

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 2 }

const failed: AttentionBooking = {
  id: 8,
  kind: 'failed',
  status: 'failed',
  age_hours: 80,
  service: { id: 9, name: 'غرفة مزدوجة' },
  provider: { id: 2, name: 'فندق الياسمين', email: 'hotel@example.com', phone: '+963 11 222 3333' },
  customer: { name: 'سارة أحمد', email: 'sara@example.com' },
  start_date: '2027-01-02',
  end_date: '2027-01-04',
  persons: 2,
  quoted_price: '80.00',
  external_reference: null,
  attempt_count: 4,
  last_error: 'Connection timed out after 10000 milliseconds',
  created_at: '2026-12-01T10:00:00Z',
}

const late: AttentionBooking = {
  ...failed,
  id: 9,
  kind: 'late',
  status: 'pending',
  age_hours: 30,
  external_reference: 'VBP-123',
  last_error: null,
  provider: { id: 3, name: 'عيادة الشام', email: null, phone: null },
}

const body = { data: [failed, late], meta, counts: { late: 1, rejected: 0, failed: 1, cancel_failed: 0 } }

describe('admin booking follow-up', () => {
  it('lists the bookings with the reason, the age and the last error, and shows the counts', async () => {
    mockApi([{ url: '/admin/bookings/attention', body }])
    renderRoutes(routes, { path: '/admin/bookings', auth })

    const row = (await screen.findByText('Connection timed out after 10000 milliseconds')).closest('tr')!
    expect(within(row).getByText('3 يومًا')).toBeInTheDocument()
    expect(within(row).getAllByText('تعذّر الإرسال').length).toBeGreaterThan(0)
    expect(within(row).getByText('سارة أحمد (sara@example.com)')).toBeInTheDocument()
    expect(screen.getByText('متأخر: 1')).toBeInTheDocument()
    expect(screen.getByText('مرفوض: 0')).toBeInTheDocument()
    expect(screen.getByText('تعذّر الإرسال: 1')).toBeInTheDocument()
    expect(screen.getByText('30 ساعة')).toBeInTheDocument()
    expect(within(row).getByRole('link', { name: '+963 11 222 3333' })).toHaveAttribute('href', 'tel:+963112223333')
    expect(within(row).getByRole('link', { name: 'hotel@example.com' })).toHaveAttribute('href', 'mailto:hotel@example.com')
    expect(screen.queryByRole('button', { name: /تأكيد|رفض|إعادة/ })).not.toBeInTheDocument()
  })

  it('shows a dash when the provider has no phone or email', async () => {
    mockApi([{ url: '/admin/bookings/attention', body }])
    renderRoutes(routes, { path: '/admin/bookings', auth })

    const row = (await screen.findByText('30 ساعة')).closest('tr')!

    expect(within(row).queryByRole('link')).not.toBeInTheDocument()
    expect(within(row).getAllByText('—').length).toBeGreaterThanOrEqual(3)
  })

  it('filters by kind', async () => {
    const requests = mockApi([{ url: '/admin/bookings/attention', body }])
    renderRoutes(routes, { path: '/admin/bookings', auth })
    await screen.findByText('Connection timed out after 10000 milliseconds')

    await userEvent.selectOptions(screen.getByLabelText('نوع المتابعة'), 'late')

    await waitFor(() => expect(requests.some((request) => (request.params as { kind?: string }).kind === 'late')).toBe(true))
  })

  it('filters by a provider from its name and clears the filter', async () => {
    const requests = mockApi([{ url: '/admin/bookings/attention', body }])
    renderRoutes(routes, { path: '/admin/bookings', auth })
    await screen.findByText('Connection timed out after 10000 milliseconds')

    await userEvent.click(screen.getAllByRole('button', { name: 'فندق الياسمين' })[0])

    expect(await screen.findByText('المزوّد: فندق الياسمين')).toBeInTheDocument()
    await waitFor(() => expect(requests.some((request) => (request.params as { provider_id?: number }).provider_id === 2)).toBe(true))

    await userEvent.click(screen.getByRole('button', { name: 'كل المزودين' }))

    expect(screen.queryByText('المزوّد: فندق الياسمين')).not.toBeInTheDocument()
  })

  it('says so when nothing needs follow-up', async () => {
    mockApi([{ url: '/admin/bookings/attention', body: { data: [], meta: { ...meta, total: 0 }, counts: { late: 0, rejected: 0, failed: 0, cancel_failed: 0 } } }])
    renderRoutes(routes, { path: '/admin/bookings', auth })

    expect(await screen.findByText('لا توجد حجوزات تحتاج متابعة.')).toBeInTheDocument()
  })
})
