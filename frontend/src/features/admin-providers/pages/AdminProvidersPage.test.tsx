import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { ProviderProfile } from '../../auth/types'
import { AdminProvidersPage } from './AdminProvidersPage'

const routes: RouteObject[] = [{ path: '/admin/providers', element: <AdminProvidersPage /> }]

const admin = makeAuth({ user: makeUser({ role: 'admin' }) })
const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

const pendingProvider: ProviderProfile = {
  id: 7,
  main_category_id: 1,
  main_category_name: 'فندق',
  business_name: 'فندق الياسمين',
  description: 'فندق في وسط دمشق.',
  account_status: 'pending',
  review_note: null,
  user: makeUser({ id: 4, name: 'خالد يوسف', email: 'hotel@example.com', role: 'provider' }),
}

describe('admin providers page', () => {
  it('lists pending providers by default', async () => {
    const requests = mockApi([{ url: '/admin/providers', body: { data: [pendingProvider], meta } }])
    renderRoutes(routes, { path: '/admin/providers', auth: admin })

    expect(await screen.findByText('فندق الياسمين')).toBeInTheDocument()
    expect(screen.getByText(/hotel@example.com/)).toBeInTheDocument()
    expect(requests[0].params).toMatchObject({ account_status: 'pending', page: 1 })
  })

  it('approves a pending provider', async () => {
    const requests = mockApi([
      { url: '/admin/providers', body: { data: [pendingProvider], meta } },
      { method: 'PATCH', url: '/admin/providers/7/review', body: { data: { ...pendingProvider, account_status: 'approved' } } },
    ])
    renderRoutes(routes, { path: '/admin/providers', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'قبول' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ account_status: 'approved' }))
  })

  it('requires a note before rejecting', async () => {
    const requests = mockApi([
      { url: '/admin/providers', body: { data: [pendingProvider], meta } },
      { method: 'PATCH', url: '/admin/providers/7/review', body: { data: { ...pendingProvider, account_status: 'rejected' } } },
    ])
    renderRoutes(routes, { path: '/admin/providers', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'رفض' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الرفض' }))
    expect(await screen.findByText('يرجى كتابة سبب الرفض.')).toBeInTheDocument()

    await userEvent.type(screen.getByLabelText('سبب الرفض'), 'الوثائق غير مكتملة.')
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الرفض' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({
        account_status: 'rejected',
        review_note: 'الوثائق غير مكتملة.',
      }),
    )
  })

  it('shows whether each provider account has a verified email', async () => {
    const unverifiedProvider: ProviderProfile = {
      ...pendingProvider,
      id: 8,
      business_name: 'مطعم الشام',
      user: makeUser({ id: 5, email: 'food@example.com', role: 'provider', email_verified: false }),
    }
    mockApi([{ url: '/admin/providers', body: { data: [pendingProvider, unverifiedProvider], meta: { ...meta, total: 2 } } }])
    renderRoutes(routes, { path: '/admin/providers', auth: admin })

    expect(await screen.findByText('مطعم الشام')).toBeInTheDocument()
    expect(screen.getByText('البريد مؤكد')).toBeInTheDocument()
    expect(screen.getByText('البريد غير مؤكد')).toBeInTheDocument()
  })
})
