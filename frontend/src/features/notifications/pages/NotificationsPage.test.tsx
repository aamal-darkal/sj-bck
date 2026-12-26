import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { NotificationBell } from '../components/NotificationBell'
import type { AppNotification } from '../types'
import { NotificationsPage } from './NotificationsPage'

const routes: RouteObject[] = [
  { path: '/notifications', element: <NotificationsPage /> },
  { path: '/bell', element: <NotificationBell icon={null} /> },
]

const auth = makeAuth({ user: makeUser({ role: 'admin' }) })
const meta = { current_page: 1, last_page: 1, per_page: 20, total: 2 }

const unread: AppNotification = {
  id: 'n-1',
  type: 'provider.registered',
  details: { message: 'مزود خدمة جديد بانتظار المراجعة: فندق الياسمين' },
  read_at: null,
  created_at: '2026-11-27T08:00:00.000000Z',
}

const read: AppNotification = {
  ...unread,
  id: 'n-2',
  details: { message: 'مزود خدمة جديد بانتظار المراجعة: مطعم الشام' },
  read_at: '2026-11-27T09:00:00.000000Z',
}

describe('notifications', () => {
  it('lists notifications and marks new ones', async () => {
    mockApi([{ url: '/notifications', body: { data: [unread, read], meta, unread_count: 1 } }])
    renderRoutes(routes, { path: '/notifications', auth })

    expect(await screen.findByText(/فندق الياسمين/)).toBeInTheDocument()
    expect(screen.getByText(/مطعم الشام/)).toBeInTheDocument()
    expect(screen.getAllByText('جديد')).toHaveLength(1)
    expect(screen.getAllByRole('button', { name: 'تعليم كمقروء' })).toHaveLength(1)
  })

  it('marks one notification as read and reloads', async () => {
    const requests = mockApi([
      { url: '/notifications', body: { data: [unread], meta, unread_count: 1 } },
      { method: 'PATCH', url: '/notifications/n-1/read', body: { data: unread } },
    ])
    renderRoutes(routes, { path: '/notifications', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'تعليم كمقروء' }))

    await waitFor(() => expect(requests.filter((request) => request.url === '/notifications')).toHaveLength(2))
    expect(requests.some((request) => request.method === 'PATCH')).toBe(true)
  })

  it('marks all notifications as read', async () => {
    const requests = mockApi([
      { url: '/notifications', body: { data: [unread], meta, unread_count: 1 } },
      { method: 'POST', url: '/notifications/read-all', status: 204 },
    ])
    renderRoutes(routes, { path: '/notifications', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'تعليم الكل كمقروء' }))

    await waitFor(() => expect(requests.some((request) => request.url === '/notifications/read-all')).toBe(true))
  })

  it('shows an empty state', async () => {
    mockApi([{ url: '/notifications', body: { data: [], meta: { ...meta, total: 0 }, unread_count: 0 } }])
    renderRoutes(routes, { path: '/notifications', auth })

    expect(await screen.findByText('لا توجد إشعارات.')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'تعليم الكل كمقروء' })).not.toBeInTheDocument()
  })

  it('shows the unread count in the header link', async () => {
    mockApi([{ url: '/notifications', body: { data: [unread], meta, unread_count: 3 } }])
    renderRoutes(routes, { path: '/bell', auth })

    expect(await screen.findByRole('link', { name: 'إشعارات جديدة: 3' })).toHaveAttribute('href', '/notifications')
  })

  it('does not ask for notifications while the email is unverified', async () => {
    const requests = mockApi([{ url: '/notifications', body: { data: [unread], meta, unread_count: 3 } }])
    renderRoutes(routes, { path: '/bell', auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    expect(await screen.findByRole('link', { name: 'لا إشعارات جديدة' })).toBeInTheDocument()
    expect(requests).toHaveLength(0)
  })
})
