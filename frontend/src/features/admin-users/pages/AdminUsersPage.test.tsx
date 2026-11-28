import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { AdminUsersPage } from './AdminUsersPage'

const routes: RouteObject[] = [{ path: '/admin/users', element: <AdminUsersPage /> }]

const admin = makeAuth({ user: makeUser({ role: 'admin' }) })
const mainAdmin = makeAuth({ user: makeUser({ id: 1, role: 'admin', is_main_admin: true }) })

afterEach(() => {
  vi.restoreAllMocks()
})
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

  it('offers promotion and removal only to the main admin, never on the main admin row', async () => {
    const main = makeUser({ id: 1, name: 'مدير النظام', email: 'admin@example.com', role: 'admin', is_main_admin: true })
    mockApi([{ url: '/admin/users', body: { data: [tourist, otherAdmin, main], meta: { ...meta, total: 3 } } }])
    renderRoutes(routes, { path: '/admin/users', auth: makeAuth({ user: main }) })

    const touristRow = (await screen.findByText('sara@example.com')).closest('tr')!
    const adminRow = screen.getByText('boss@example.com').closest('tr')!
    const mainRow = screen.getByText('admin@example.com').closest('tr')!

    expect(within(touristRow).getByRole('button', { name: 'ترقية إلى مدير' })).toBeInTheDocument()
    expect(within(adminRow).getByRole('button', { name: 'إزالة صلاحية المدير' })).toBeInTheDocument()
    expect(within(mainRow).queryByRole('button')).not.toBeInTheDocument()
    expect(within(mainRow).getByText('المدير الرئيسي')).toBeInTheDocument()
  })

  it('shows no role buttons to an ordinary admin', async () => {
    mockApi([{ url: '/admin/users', body: { data: [tourist, otherAdmin], meta } }])
    renderRoutes(routes, { path: '/admin/users', auth: admin })

    await screen.findByText('sara@example.com')

    expect(screen.queryByRole('button', { name: 'ترقية إلى مدير' })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'إزالة صلاحية المدير' })).not.toBeInTheDocument()
  })

  it('promotes a tourist after confirmation and reloads the list', async () => {
    const requests = mockApi([
      { url: '/admin/users', body: { data: [tourist], meta } },
      { method: 'PATCH', url: '/admin/users/2/role', body: { data: { ...tourist, role: 'admin' } } },
    ])
    renderRoutes(routes, { path: '/admin/users', auth: mainAdmin })

    await userEvent.click(await screen.findByRole('button', { name: 'ترقية إلى مدير' }))
    expect(screen.getByRole('dialog', { name: 'ترقية «سارة أحمد» إلى مدير؟ سيُسجَّل خروجه من كل الأجهزة.' })).toBeInTheDocument()
    await acceptConfirm()

    await waitFor(() => expect(requests.filter((request) => request.url === '/admin/users')).toHaveLength(2))
    expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ role: 'admin' })
  })

  it('removes an admin after confirmation', async () => {
    const requests = mockApi([
      { url: '/admin/users', body: { data: [otherAdmin], meta } },
      { method: 'PATCH', url: '/admin/users/3/role', body: { data: { ...otherAdmin, role: 'tourist' } } },
    ])
    renderRoutes(routes, { path: '/admin/users', auth: mainAdmin })

    await userEvent.click(await screen.findByRole('button', { name: 'إزالة صلاحية المدير' }))
    await acceptConfirm()

    await waitFor(() => expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ role: 'tourist' }))
  })

  it('sends nothing when the confirmation is cancelled', async () => {
    const requests = mockApi([{ url: '/admin/users', body: { data: [tourist], meta } }])
    renderRoutes(routes, { path: '/admin/users', auth: mainAdmin })

    await userEvent.click(await screen.findByRole('button', { name: 'ترقية إلى مدير' }))
    await userEvent.click(screen.getByRole('button', { name: 'تراجع' }))

    expect(screen.queryByRole('dialog')).not.toBeInTheDocument()
    expect(requests.filter((request) => request.method === 'PATCH')).toHaveLength(0)
  })

  it('shows why a promotion was refused', async () => {
    mockApi([
      { url: '/admin/users', body: { data: [tourist], meta } },
      {
        method: 'PATCH',
        url: '/admin/users/2/role',
        status: 422,
        body: { errors: { role: ['لا يمكن ترقية سائح لديه حجز نشط، لأنه لن يستطيع إلغاءه بعد أن يصبح مديراً.'] } },
      },
    ])
    renderRoutes(routes, { path: '/admin/users', auth: mainAdmin })

    await userEvent.click(await screen.findByRole('button', { name: 'ترقية إلى مدير' }))
    await acceptConfirm()

    expect(await screen.findByRole('alert')).toHaveTextContent('لا يمكن ترقية سائح لديه حجز نشط، لأنه لن يستطيع إلغاءه بعد أن يصبح مديراً.')
  })
})
