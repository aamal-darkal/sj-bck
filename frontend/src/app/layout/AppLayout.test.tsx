import { fireEvent, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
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
    expect(screen.queryByRole('link', { name: /شعارات/ })).not.toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تسجيل الخروج' })).toBeInTheDocument()
    expect(within(nav).getByRole('link', { name: 'تأكيد البريد' })).toHaveAttribute('href', '/verify-email')

    await new Promise((resolve) => setTimeout(resolve, 20))
    expect(requests).toHaveLength(0)
  })

  it('shows the unread count on the bell beside the notifications entry', async () => {
    mockApi([{ ...notifications, body: { ...notifications.body, unread_count: 3 } }])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser({ role: 'admin' }) }) })

    const bell = await screen.findByRole('link', { name: 'إشعارات جديدة: 3' })
    expect(bell).toHaveTextContent('3')
    expect(bell).toHaveAttribute('href', '/notifications')
    expect(screen.getByRole('link', { name: 'الإشعارات' })).toHaveAttribute('href', '/notifications')
  })

  it('shows the role menu and the notifications to a verified user', async () => {
    const requests = mockApi([notifications])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })

    expect(within(screen.getByRole('navigation', { name: 'القائمة الرئيسية' })).getByRole('link', { name: 'خططي' })).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'الإشعارات' })).toBeInTheDocument()
    await waitFor(() => expect(requests.map((request) => request.url)).toContain('/notifications'))
  })

  it('shows the footer to guests and tourists only, and the logo takes the others to their dashboard', async () => {
    mockApi([notifications])
    const guest = renderRoutes(routes, { auth: makeAuth() })
    expect(screen.getByRole('contentinfo')).toBeInTheDocument()
    guest.unmount()

    const tourist = renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })
    expect(screen.getByRole('contentinfo')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'رحلة ذكية' })).toHaveAttribute('href', '/')
    tourist.unmount()

    const provider = { id: 1, main_category_id: 5, business_name: 'فندق الياسمين', description: '', account_status: 'approved' as const, review_note: null }
    for (const [user, home] of [
      [makeUser({ role: 'provider', provider }), '/provider'],
      [makeUser({ role: 'admin' }), '/admin'],
    ] as const) {
      const view = renderRoutes(routes, { auth: makeAuth({ user }) })
      expect(screen.queryByRole('contentinfo')).not.toBeInTheDocument()
      expect(screen.getByRole('link', { name: 'رحلة ذكية' })).toHaveAttribute('href', home)
      view.unmount()
    }
  })

  it('opens a list with signing out under the name of a tourist, and closes it with Escape or a click outside', async () => {
    mockApi([notifications])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser({ name: 'سائح تجريبي' }) }) })
    const user = userEvent.setup()
    const trigger = screen.getByRole('button', { name: 'حساب سائح تجريبي' })
    const list = within(trigger.parentElement!)

    expect(list.queryByRole('button', { name: 'تسجيل الخروج' })).not.toBeInTheDocument()
    await user.click(trigger)
    expect(list.getByRole('button', { name: 'تسجيل الخروج' })).toBeInTheDocument()
    await user.keyboard('{Escape}')
    expect(trigger).toHaveAttribute('aria-expanded', 'false')

    await user.click(trigger)
    await user.click(screen.getByRole('main'))
    expect(trigger).toHaveAttribute('aria-expanded', 'false')
  })

  it('marks the section of an admin page, and its first link leads to the dashboard', async () => {
    mockApi([notifications])
    const page: RouteObject[] = [{ element: <AppLayout />, children: [{ path: '/admin/places/:id', element: <p>مكان</p> }] }]
    renderRoutes(page, { path: '/admin/places/3', auth: makeAuth({ user: makeUser({ role: 'admin' }) }) })

    expect(screen.getByRole('link', { name: 'الأماكن' })).toHaveAttribute('aria-current', 'page')
    expect(screen.getByRole('link', { name: 'لوحة التحكم' })).toHaveAttribute('href', '/admin')
    expect(screen.getByRole('link', { name: 'لوحة التحكم' })).not.toHaveAttribute('aria-current')
    expect(screen.getByRole('link', { name: 'قوالب الخدمات' })).toHaveAttribute('href', '/admin/templates')
  })

  it('opens the menu with its button and closes it with Escape and when a link is followed', async () => {
    mockApi([notifications])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })
    const user = userEvent.setup()

    await user.click(screen.getByRole('button', { name: 'فتح القائمة' }))
    expect(screen.getByRole('button', { name: 'إغلاق القائمة' })).toHaveAttribute('aria-expanded', 'true')
    await user.keyboard('{Escape}')
    await user.click(screen.getByRole('button', { name: 'فتح القائمة' }))
    await user.click(screen.getByRole('link', { name: 'الرئيسية' }))
    expect(await screen.findByRole('button', { name: 'فتح القائمة' })).toHaveAttribute('aria-expanded', 'false')
  })

  it('closes the open menu when the mouse leaves it or on a press outside', async () => {
    mockApi([notifications])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })
    const open = async () => userEvent.click(await screen.findByRole('button', { name: 'فتح القائمة' }))

    await open()
    await userEvent.click(screen.getByRole('main'))
    expect(screen.getByRole('button', { name: 'فتح القائمة' })).toBeInTheDocument()

    await open()
    fireEvent.mouseLeave(screen.getByRole('banner'))
    expect(await screen.findByRole('button', { name: 'فتح القائمة' })).toBeInTheDocument()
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
