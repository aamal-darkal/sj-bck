import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { AdminUsersPage } from './AdminUsersPage'

const routes: RouteObject[] = [{ path: '/admin/users', element: <AdminUsersPage /> }]

const admin = makeAuth({ user: makeUser({ role: 'admin' }) })
const meta = { current_page: 1, last_page: 1, per_page: 20, total: 2 }

const tourist = makeUser({ id: 2, name: 'سارة أحمد', email: 'sara@example.com' })
const otherAdmin = makeUser({ id: 3, name: 'مدير آخر', email: 'boss@example.com', role: 'admin' })

describe('admin users page', () => {
  it('lists users and offers blocking only for non-admins', async () => {
    mockApi([{ url: '/admin/users', body: { data: [tourist, otherAdmin], meta } }])
    renderRoutes(routes, { path: '/admin/users', auth: admin })

    const touristRow = (await screen.findByText('sara@example.com')).closest('tr')!
    const adminRow = screen.getByText('boss@example.com').closest('tr')!

    expect(within(touristRow).getByRole('button', { name: 'حظر' })).toBeInTheDocument()
    expect(within(adminRow).queryByRole('button')).not.toBeInTheDocument()
  })

  it('shows whether each account has a verified email', async () => {
    const unverified = makeUser({ id: 6, name: 'رامي سعيد', email: 'rami@example.com', email_verified: false })
    mockApi([{ url: '/admin/users', body: { data: [tourist, unverified], meta } }])
    renderRoutes(routes, { path: '/admin/users', auth: admin })

    const verifiedRow = (await screen.findByText('sara@example.com')).closest('tr')!
    const unverifiedRow = screen.getByText('rami@example.com').closest('tr')!

    expect(within(verifiedRow).getByText('البريد مؤكد')).toBeInTheDocument()
    expect(within(unverifiedRow).getByText('البريد غير مؤكد')).toBeInTheDocument()
  })

  it('sends the filters and resets to the first page', async () => {
    const requests = mockApi([{ url: '/admin/users', body: { data: [tourist], meta } }])
    renderRoutes(routes, { path: '/admin/users', auth: admin })
    await screen.findByText('sara@example.com')

    await userEvent.type(screen.getByLabelText('بحث بالاسم أو البريد'), 'sara')
    await userEvent.selectOptions(screen.getByLabelText('الدور'), 'tourist')
    await userEvent.click(screen.getByRole('button', { name: 'تطبيق' }))

    await waitFor(() => expect(requests.at(-1)?.params).toMatchObject({ page: 1, role: 'tourist', search: 'sara' }))
  })

  it('blocks a user and reloads the list', async () => {
    const requests = mockApi([
      { url: '/admin/users', body: { data: [tourist], meta } },
      { method: 'PATCH', url: '/admin/users/2/status', body: { data: { ...tourist, status: 'blocked' } } },
    ])
    renderRoutes(routes, { path: '/admin/users', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'حظر' }))

    await waitFor(() => expect(requests.filter((request) => request.url === '/admin/users')).toHaveLength(2))
    expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ status: 'blocked' })
  })

  it('shows why a status change was refused', async () => {
    mockApi([
      { url: '/admin/users', body: { data: [tourist], meta } },
      { method: 'PATCH', url: '/admin/users/2/status', status: 403, body: { message: 'لا يمكن تغيير حالة حساب مدير.' } },
    ])
    renderRoutes(routes, { path: '/admin/users', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'حظر' }))

    expect(await screen.findByText('لا يمكن تغيير حالة حساب مدير.')).toBeInTheDocument()
  })
})
