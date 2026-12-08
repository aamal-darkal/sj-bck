import { screen, waitFor, within } from '@testing-library/react'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../test/render'
import { AppLayout } from './AppLayout'

const routes: RouteObject[] = [{ element: <AppLayout />, children: [{ index: true, element: <p>الرئيسية</p> }] }]

const notifications = { url: '/notifications', body: { data: [], meta: { current_page: 1, last_page: 1, per_page: 20, total: 0 }, unread_count: 0 } }

describe('app layout', () => {
  it('shows only the verify link and logout to an unverified user, without protected requests', async () => {
    const requests = mockApi([notifications])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    const nav = screen.getByRole('navigation', { name: 'القائمة الرئيسية' })
    expect(screen.queryByRole('link', { name: 'خططي' })).not.toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'الإشعارات' })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تسجيل الخروج' })).toBeInTheDocument()
    expect(within(nav).getByRole('link', { name: 'تأكيد البريد' })).toHaveAttribute('href', '/verify-email')

    await new Promise((resolve) => setTimeout(resolve, 20))
    expect(requests).toHaveLength(0)
  })

  it('shows the role menu and the notifications to a verified user', async () => {
    const requests = mockApi([notifications])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })

    expect(screen.getByRole('link', { name: 'خططي' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'الإشعارات' })).toBeInTheDocument()
    await waitFor(() => expect(requests.map((request) => request.url)).toContain('/notifications'))
  })

  it('shows the group trips entry only to approved providers whose category offers them', async () => {
    const category = (offers: boolean) => ({ url: '/categories', body: { data: [{ id: 5, name: 'مكتب سياحي', offers_group_trips: offers, trip_types: [], sub_categories: [] }] } })
    const provider = (accountStatus: 'approved' | 'pending') =>
      makeAuth({
        user: makeUser({
          role: 'provider',
          provider: { id: 1, main_category_id: 5, business_name: 'مكتب الشام', description: '', account_status: accountStatus, review_note: null },
        }),
      })

    mockApi([notifications, category(true)])
    const office = renderRoutes(routes, { auth: provider('approved') })
    expect(await screen.findByRole('link', { name: 'الرحلات الجماعية' })).toHaveAttribute('href', '/provider/group-trips')
    office.unmount()

    mockApi([notifications, category(false)])
    const other = renderRoutes(routes, { auth: provider('approved') })
    await waitFor(() => expect(screen.getByRole('link', { name: 'خدماتي' })).toBeInTheDocument())
    expect(screen.queryByRole('link', { name: 'الرحلات الجماعية' })).not.toBeInTheDocument()
    other.unmount()

    const requests = mockApi([notifications, category(true)])
    renderRoutes(routes, { auth: provider('pending') })
    await new Promise((resolve) => setTimeout(resolve, 20))
    expect(requests.map((request) => request.url)).not.toContain('/categories')
  })
})
