import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { Page } from '../../../shared/ui'
import type { AdminStatistics } from '../types'
import { AdminDashboardPage } from './AdminDashboardPage'

const routes: RouteObject[] = [{ path: '/admin', element: <AdminDashboardPage /> }]

const auth = makeAuth({ user: makeUser({ role: 'admin' }) })

const counts = { sending: 1, pending: 2, confirmed: 7, rejected: 3, cancel_requested: 0, cancelled: 4, failed: 5 }

const statistics: AdminStatistics = {
  days: 30,
  users: { tourists: 40, providers: 9, admins: 2, blocked: 3 },
  providers: { pending: 4, approved: 5, rejected: 1 },
  services: { visible: 21, hidden: 6 },
  places: { active: 46, inactive: 1 },
  plans: { tourism: 12, medical: 3, educational: 2 },
  bookings: {
    by_status: counts,
    recent: { total: 11, by_status: { ...counts, confirmed: 2, pending: 1, sending: 0, rejected: 1, cancelled: 0, failed: 0 }, by_day: [{ date: '2027-01-01', count: 4 }, { date: '2027-01-02', count: 7 }] },
    attention: { late: 2, rejected: 3, failed: 5, cancel_failed: 1 },
  },
  complaints: { open: 8 },
  ratings: { hidden_comments: 2 },
  group_trips: { open: 3, full: 1, closed: 2, cancelled: 1, registered_persons: 27 },
}

function figure(group: string, label: string): HTMLElement {
  return within(screen.getByRole('region', { name: group })).getByText(label).closest('div')!
}

describe('admin dashboard', () => {
  it('shows the current totals and links the actionable ones', async () => {
    mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    renderRoutes(routes, { path: '/admin', auth })

    expect(await screen.findByRole('heading', { name: 'الأرقام الحالية' })).toBeInTheDocument()
    expect(within(figure('الحسابات', 'السياح')).getByText('40')).toBeInTheDocument()
    expect(within(figure('طلبات المزودين', 'قيد المراجعة')).getByText('4')).toBeInTheDocument()
    expect(within(figure('الرحلات الجماعية', 'الأشخاص المسجلون')).getByText('27')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'شكاوى مفتوحة' })).toHaveAttribute('href', '/admin/complaints?status=open')
    expect(screen.getByRole('link', { name: 'قيد المراجعة' })).toHaveAttribute('href', '/admin/providers')
  })

  it('opens every table from its number, already filtered', async () => {
    mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    renderRoutes(routes, { path: '/admin', auth })

    await screen.findByRole('heading', { name: 'الأرقام الحالية' })
    const link = (group: string, name: string) => within(screen.getByRole('region', { name: group })).getByRole('link', { name })
    expect(link('الحسابات', 'المحظورون')).toHaveAttribute('href', '/admin/users?status=blocked')
    expect(link('خطط السياح', 'علاجية')).toHaveAttribute('href', '/admin/plans?trip_type=medical')
    expect(link('الخدمات', 'مخفية')).toHaveAttribute('href', '/admin/services?is_visible=0')
    expect(link('الرحلات الجماعية', 'مكتملة')).toHaveAttribute('href', '/admin/group-trips?status=full')
    expect(link('كل الحجوزات حسب الحالة (لا تتأثر بالفترة)', 'مؤكّد')).toHaveAttribute('href', '/admin/all-bookings?status=confirmed')
    expect(screen.getByRole('link', { name: 'مؤكّد: 2' })).toHaveAttribute('href', '/admin/all-bookings?status=confirmed&days=30')
  })

  it('shows an arrow back to the dashboard on the page a number opens', async () => {
    mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    const { router } = renderRoutes([...routes, { path: '/admin/all-bookings', element: <Page title="كل الحجوزات">-</Page> }], { path: '/admin', auth })

    await userEvent.click(await screen.findByRole('link', { name: 'مؤكّد: 2' }))
    await userEvent.click(await screen.findByRole('link', { name: 'رجوع' }))

    expect(router.state.location.pathname).toBe('/admin')
    expect(screen.queryByRole('link', { name: 'رجوع' })).not.toBeInTheDocument()
  })

  it('links the late, rejected and failed counts to the follow-up page', async () => {
    mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    renderRoutes(routes, { path: '/admin', auth })

    expect(await screen.findByRole('link', { name: 'متأخرة' })).toHaveAttribute('href', '/admin/bookings?kind=late')
    expect(screen.getByRole('link', { name: 'مرفوضة' })).toHaveAttribute('href', '/admin/bookings?kind=rejected')
    expect(screen.getByRole('link', { name: 'تعذّر إرسالها' })).toHaveAttribute('href', '/admin/bookings?kind=failed')
    expect(screen.getByRole('link', { name: 'تعذّر إلغاؤها عند المزوّد' })).toHaveAttribute('href', '/admin/bookings?kind=cancel_failed')
  })

  it('says that the range affects only the recent booking figures', async () => {
    mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    renderRoutes(routes, { path: '/admin', auth })

    expect(await screen.findByText('هذه مجاميع حالية، ولا تتأثر باختيار الفترة الزمنية الخاص بالحجوزات.')).toBeInTheDocument()
    expect(screen.getByText('تؤثر الفترة المختارة على قسم «الحجوزات المنشأة في الفترة» فقط.')).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'كل الحجوزات حسب الحالة (لا تتأثر بالفترة)' })).toBeInTheDocument()
    expect(screen.getByRole('region', { name: 'تحتاج متابعة (لا تتأثر بالفترة)' })).toBeInTheDocument()
  })

  it('asks for 30 days first and reloads the bookings when the range changes', async () => {
    const requests = mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    renderRoutes(routes, { path: '/admin', auth })

    expect(await screen.findByRole('region', { name: 'الحجوزات المنشأة في آخر 30 يومًا' })).toBeInTheDocument()
    expect((requests[0].params as { days: number }).days).toBe(30)

    await userEvent.selectOptions(screen.getByLabelText('الفترة'), 'آخر 90 يومًا')

    await waitFor(() => expect(requests.some((request) => (request.params as { days: number }).days === 90)).toBe(true))
  })

  it('shows the recent figures apart from the all-time ones', async () => {
    mockApi([{ url: '/admin/statistics', body: { data: statistics } }])
    renderRoutes(routes, { path: '/admin', auth })

    const recent = await screen.findByRole('region', { name: 'الحجوزات المنشأة في آخر 30 يومًا' })
    expect(within(recent).getByText('11')).toBeInTheDocument()
    expect(within(recent).getAllByRole('cell').map((cell) => cell.textContent)).toEqual(['4', '7'])
    expect(screen.getByText('مؤكّد: 2')).toBeInTheDocument()
    expect(screen.queryByText(/^ملغى: /)).not.toBeInTheDocument()
    expect(within(screen.getByRole('region', { name: 'كل الحجوزات حسب الحالة (لا تتأثر بالفترة)' })).getByText('مؤكّد').closest('div')).toHaveTextContent('7')
  })

  it('shows the error when the numbers cannot be loaded', async () => {
    mockApi([{ url: '/admin/statistics', status: 500, body: { message: 'خطأ' } }])
    renderRoutes(routes, { path: '/admin', auth })

    expect(await screen.findByRole('alert')).toBeInTheDocument()
  })
})
