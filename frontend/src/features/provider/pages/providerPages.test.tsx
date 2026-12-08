import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { ProviderProfile } from '../../auth/types'
import { ProviderRegisterPage } from './ProviderRegisterPage'
import { ProviderStatusPage } from './ProviderStatusPage'

const routes: RouteObject[] = [
  { path: '/provider/register', element: <ProviderRegisterPage /> },
  { path: '/provider/status', element: <ProviderStatusPage /> },
  { path: '/provider', element: <p>لوحة المزود</p> },
]

const categories = [
  { id: 1, name: 'فندق', offers_group_trips: false, trip_types: [], sub_categories: [{ id: 11, category_id: 1, name: 'فندق تراثي' }] },
  { id: 2, name: 'مشفى', offers_group_trips: false, trip_types: [], sub_categories: [{ id: 21, category_id: 2, name: 'مشفى عيون' }] },
]

function profile(overrides: Partial<ProviderProfile> = {}): ProviderProfile {
  return {
    id: 5,
    main_category_id: 1,
    business_name: 'فندق الياسمين',
    description: 'فندق في دمشق',
    account_status: 'pending',
    review_note: null,
    ...overrides,
  }
}

async function fillAccount() {
  await userEvent.type(screen.getByLabelText('الاسم'), 'خالد يوسف')
  await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'hotel@example.com')
  await userEvent.type(screen.getByLabelText('كلمة المرور'), 'secret123')
  await userEvent.type(screen.getByLabelText('تأكيد كلمة المرور'), 'secret123')
  await userEvent.type(screen.getByLabelText('اسم المنشأة'), 'فندق الياسمين')
  await userEvent.type(screen.getByLabelText('الوصف'), 'فندق في وسط دمشق.')
}

describe('provider sign-up', () => {
  it('shows only the sub-categories of the chosen main category', async () => {
    mockApi([{ url: '/categories', body: { data: categories } }])
    renderRoutes(routes, { path: '/provider/register' })

    await userEvent.selectOptions(await screen.findByLabelText('التصنيف الرئيسي'), '2')

    expect(screen.getByLabelText('مشفى عيون')).toBeInTheDocument()
    expect(screen.queryByLabelText('فندق تراثي')).not.toBeInTheDocument()
  })

  it('registers with numeric ids and opens the review status page', async () => {
    const user = makeUser({ role: 'provider', provider: profile() })
    const requests = mockApi([
      { url: '/categories', body: { data: categories } },
      { method: 'POST', url: '/auth/register/provider', body: { data: user, token: 'provider-token' } },
    ])
    const auth = makeAuth()
    renderRoutes(routes, { path: '/provider/register', auth })

    await fillAccount()
    await userEvent.selectOptions(await screen.findByLabelText('التصنيف الرئيسي'), '1')
    await userEvent.click(screen.getByLabelText('فندق تراثي'))
    await userEvent.click(screen.getByRole('button', { name: 'تسجيل' }))

    await screen.findByRole('heading', { name: 'حالة حساب المزود' })
    expect(auth.startSession).toHaveBeenCalledWith('provider-token', user)
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({
      business_name: 'فندق الياسمين',
      main_category_id: 1,
      sub_category_ids: [11],
    })
  })

  it('shows the registration rate-limit message from the server', async () => {
    mockApi([
      { url: '/categories', body: { data: categories } },
      {
        method: 'POST',
        url: '/auth/register/provider',
        status: 429,
        body: { message: 'محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.', reason: 'too_many_attempts' },
      },
    ])
    renderRoutes(routes, { path: '/provider/register' })

    await fillAccount()
    await userEvent.selectOptions(await screen.findByLabelText('التصنيف الرئيسي'), '1')
    await userEvent.click(screen.getByRole('button', { name: 'تسجيل' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.')
  })

  it('requires a main category', async () => {
    mockApi([{ url: '/categories', body: { data: categories } }])
    renderRoutes(routes, { path: '/provider/register' })

    await fillAccount()
    await screen.findByLabelText('التصنيف الرئيسي')
    await userEvent.click(screen.getByRole('button', { name: 'تسجيل' }))

    expect(await screen.findByText('يرجى اختيار التصنيف الرئيسي.')).toBeInTheDocument()
  })

  it('shows a server error on a sub-category', async () => {
    mockApi([
      { url: '/categories', body: { data: categories } },
      {
        method: 'POST',
        url: '/auth/register/provider',
        status: 422,
        body: { errors: { 'sub_category_ids.0': ['قيمة التصنيف الفرعي المختارة غير صالحة.'] } },
      },
    ])
    renderRoutes(routes, { path: '/provider/register' })

    await fillAccount()
    await userEvent.selectOptions(await screen.findByLabelText('التصنيف الرئيسي'), '1')
    await userEvent.click(screen.getByLabelText('فندق تراثي'))
    await userEvent.click(screen.getByRole('button', { name: 'تسجيل' }))

    expect(await screen.findByText('قيمة التصنيف الفرعي المختارة غير صالحة.')).toBeInTheDocument()
  })
})

describe('provider review status', () => {
  it('tells a pending provider the account is under review', () => {
    renderRoutes(routes, { path: '/provider/status', auth: makeAuth({ user: makeUser({ role: 'provider', provider: profile() }) }) })

    expect(screen.getByText('قيد المراجعة')).toBeInTheDocument()
    expect(screen.getByText(/حسابك قيد المراجعة/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تحديث الحالة' })).toBeInTheDocument()
  })

  it('shows the review note to a rejected provider', () => {
    const rejected = profile({ account_status: 'rejected', review_note: 'الوثائق غير مكتملة.' })
    renderRoutes(routes, { path: '/provider/status', auth: makeAuth({ user: makeUser({ role: 'provider', provider: rejected }) }) })

    expect(screen.getByText('الوثائق غير مكتملة.')).toBeInTheDocument()
  })

  it('links an approved provider to the dashboard', () => {
    const approved = profile({ account_status: 'approved' })
    renderRoutes(routes, { path: '/provider/status', auth: makeAuth({ user: makeUser({ role: 'provider', provider: approved }) }) })

    expect(screen.getByRole('link', { name: 'الانتقال إلى لوحة المزود' })).toHaveAttribute('href', '/provider')
  })
})
