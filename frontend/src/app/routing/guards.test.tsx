import { screen } from '@testing-library/react'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, renderRoutes } from '../../test/render'
import { RequireApprovedProvider, RequireAuth, RequireGuest } from './guards'
import { homePath } from './homePath'

const routes: RouteObject[] = [
  { path: '/', element: <p>الرئيسية</p> },
  { path: '/login', element: <p>صفحة الدخول</p> },
  { path: '/provider/status', element: <p>حالة المزود</p> },
  { path: '/admin/users', element: <p>المستخدمون</p> },
  { element: <RequireAuth allowUnverified />, children: [{ path: '/verify-email', element: <p>تأكيد البريد</p> }] },
  { element: <RequireGuest />, children: [{ path: '/register', element: <p>إنشاء حساب</p> }] },
  { element: <RequireAuth roles={['admin']} />, children: [{ path: '/admin/secret', element: <p>صفحة المدير</p> }] },
  {
    element: <RequireAuth roles={['provider']} />,
    children: [{ element: <RequireApprovedProvider />, children: [{ path: '/provider', element: <p>لوحة المزود</p> }] }],
  },
]

const pendingProvider = makeUser({
  role: 'provider',
  provider: {
    id: 1,
    main_category_id: 1,
    business_name: 'فندق الياسمين',
    description: '',
    account_status: 'pending',
    review_note: null,
  },
})

describe('route guards', () => {
  it('sends guests to the login page', async () => {
    renderRoutes(routes, { path: '/admin/secret' })

    expect(await screen.findByText('صفحة الدخول')).toBeInTheDocument()
  })

  it('sends users without the role to their own home page', async () => {
    renderRoutes(routes, { path: '/admin/secret', auth: makeAuth({ user: makeUser() }) })

    expect(await screen.findByText('الرئيسية')).toBeInTheDocument()
  })

  it('lets users with the role in', async () => {
    renderRoutes(routes, { path: '/admin/secret', auth: makeAuth({ user: makeUser({ role: 'admin' }) }) })

    expect(await screen.findByText('صفحة المدير')).toBeInTheDocument()
  })

  it('keeps pending providers on the review status page', async () => {
    renderRoutes(routes, { path: '/provider', auth: makeAuth({ user: pendingProvider }) })

    expect(await screen.findByText('حالة المزود')).toBeInTheDocument()
  })

  it('sends signed-in users away from guest pages', async () => {
    renderRoutes(routes, { path: '/register', auth: makeAuth({ user: makeUser({ role: 'admin' }) }) })

    expect(await screen.findByText('المستخدمون')).toBeInTheDocument()
  })

  it('sends unverified users to the verify email page before any role check', async () => {
    renderRoutes(routes, { path: '/admin/secret', auth: makeAuth({ user: makeUser({ role: 'admin', email_verified: false }) }) })

    expect(await screen.findByText('تأكيد البريد')).toBeInTheDocument()
  })

  it('sends unverified pending providers to the verify email page first', async () => {
    renderRoutes(routes, { path: '/provider', auth: makeAuth({ user: { ...pendingProvider, email_verified: false } }) })

    expect(await screen.findByText('تأكيد البريد')).toBeInTheDocument()
  })

  it('lets unverified users reach the verify email page', async () => {
    renderRoutes(routes, { path: '/verify-email', auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    expect(await screen.findByText('تأكيد البريد')).toBeInTheDocument()
  })

  it('sends unverified users away from guest pages to the verify email page', async () => {
    renderRoutes(routes, { path: '/register', auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    expect(await screen.findByText('تأكيد البريد')).toBeInTheDocument()
  })

  it('waits while the session is loading', () => {
    renderRoutes(routes, { path: '/admin/secret', auth: makeAuth({ isLoading: true }) })

    expect(screen.getByRole('status')).toHaveTextContent('جارٍ التحميل')
  })

  it('picks a home page by role and review status', () => {
    expect(homePath(makeUser())).toBe('/')
    expect(homePath(makeUser({ role: 'admin', email_verified: false }))).toBe('/verify-email')
    expect(homePath(makeUser({ role: 'admin' }))).toBe('/admin/users')
    expect(homePath(pendingProvider)).toBe('/provider/status')
    expect(homePath({ ...pendingProvider, provider: { ...pendingProvider.provider!, account_status: 'approved' } })).toBe('/provider')
  })
})
