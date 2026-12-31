import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { OwnRating, PublicRating } from '../../ratings/types'
import type { ServiceDetail } from '../types'
import { ServiceDetailPage } from './ServiceDetailPage'

const routes: RouteObject[] = [{ path: '/services/:serviceId', element: <ServiceDetailPage /> }]

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 2 }

const room: ServiceDetail = {
  id: 9,
  name: 'غرفة مزدوجة',
  template_name: 'غرفة فندقية',
  provider_name: 'فندق الياسمين',
  price: '40.00',
  pricing_unit: 'per_night',
  estimated_duration_minutes: null,
  avg_rating: '4.50',
  ratings_count: 2,
}

const ratings: PublicRating[] = [
  { id: 1, stars: 5, comment: 'نظيفة وهادئة', comment_hidden: false, author_first_name: 'عبد الله', created_at: '2026-11-20T10:00:00Z', updated_at: '2026-11-20T10:00:00Z' },
  { id: 2, stars: 4, comment: null, comment_hidden: true, author_first_name: 'ليلى', created_at: '2026-11-21T10:00:00Z', updated_at: '2026-11-21T10:00:00Z' },
]

const mine: OwnRating = { id: 3, stars: 2, comment: 'تعليقي', hidden_by_admin: true, created_at: '2026-11-22T10:00:00Z', updated_at: '2026-11-22T10:00:00Z' }

const tourist = makeAuth({ user: makeUser() })

function mockService(extra: Parameters<typeof mockApi>[0] = []) {
  return mockApi([
    { url: '/services/9', body: { data: room } },
    { url: '/services/9/ratings', body: { data: ratings, meta } },
    ...extra,
  ])
}

afterEach(() => {
  vi.restoreAllMocks()
})

describe('service page activity and treatment', () => {
  it('shows the activity level and the treatment phases when there are any', async () => {
    mockApi([
      { url: '/services/9', body: { data: { ...room, activity_level: 'active', treatment_phases: [{ days: 2, max_activity: 'normal' }] } } },
      { url: '/services/9/ratings', body: { data: [], meta: { ...meta, total: 0 } } },
    ])
    renderRoutes(routes, { path: '/services/9' })

    expect(await screen.findByText('نشاط حركي')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'فترة العلاج' })).toBeInTheDocument()
    expect(screen.getByText('أيام العلاج 1–2: نشاط عادي على الأكثر')).toBeInTheDocument()
  })

  it('shows neither for other services', async () => {
    mockService()
    renderRoutes(routes, { path: '/services/9' })

    await screen.findByRole('heading', { name: 'غرفة مزدوجة' })
    expect(screen.queryByRole('heading', { name: 'فترة العلاج' })).not.toBeInTheDocument()
  })
})

describe('service page provider details', () => {
  it('shows the public contacts as links, the working hours and the images', async () => {
    mockApi([
      {
        url: '/services/9',
        body: {
          data: {
            ...room,
            provider: {
              id: 2,
              business_name: 'فندق الياسمين',
              main_image_url: '/uploads/main.jpg',
              contacts: [
                { type: 'phone', value: '+963 11 111 1111' },
                { type: 'telegram', value: '@yasmin_hotel' },
                { type: 'website', value: 'https://example.com/yasmin' },
              ],
              working_hours: [{ day_of_week: 0, opens_at: '09:00', closes_at: '17:00' }],
              images: [{ id: 1, url: '/uploads/lobby.jpg' }],
            },
          },
        },
      },
      { url: '/services/9/ratings', body: { data: [], meta: { ...meta, total: 0 } } },
    ])
    renderRoutes(routes, { path: '/services/9' })

    const section = await screen.findByRole('region', { name: 'مزود الخدمة' })
    expect(within(section).getByRole('link', { name: '+963 11 111 1111' })).toHaveAttribute('href', 'tel:+963111111111')
    expect(within(section).getByRole('link', { name: '@yasmin_hotel' })).toHaveAttribute('href', 'https://t.me/yasmin_hotel')
    expect(within(section).getByRole('link', { name: 'https://example.com/yasmin' })).toBeInTheDocument()
    expect(within(section).getByRole('list', { name: 'ساعات العمل' })).toHaveTextContent('09:00 – 17:00')
    expect(within(section).getAllByRole('img')).toHaveLength(2)
  })
})

describe('service page template fields', () => {
  it('shows the filled fields with their labels, linking web addresses only', async () => {
    mockApi([
      {
        url: '/services/9',
        body: {
          data: {
            ...room,
            details: [
              { label: 'عدد الأسرّة', type: 'number', value: 2 },
              { label: 'موقف سيارات', type: 'boolean', value: false },
              { label: 'جولة مصورة', type: 'url', value: 'https://example.com/tour' },
              { label: 'ملف', type: 'url', value: 'ftp://example.com/file' },
            ],
          },
        },
      },
      { url: '/services/9/ratings', body: { data: [], meta: { ...meta, total: 0 } } },
    ])
    renderRoutes(routes, { path: '/services/9' })

    const section = await screen.findByRole('region', { name: 'تفاصيل الخدمة' })
    expect(section).toHaveTextContent('عدد الأسرّة: 2')
    expect(section).toHaveTextContent('موقف سيارات: لا')
    expect(within(section).getAllByRole('link')).toHaveLength(1)
    expect(within(section).getByRole('link', { name: 'https://example.com/tour' })).toBeInTheDocument()
  })
})

describe('service page ratings', () => {
  it('shows the average, first names and hides moderated comments', async () => {
    mockService()
    renderRoutes(routes, { path: '/services/9' })

    expect(await screen.findByRole('heading', { name: 'غرفة مزدوجة' })).toBeInTheDocument()
    expect(screen.getByText('40.00 $ لليلة')).toBeInTheDocument()

    const section = screen.getByRole('region', { name: 'التقييمات' })
    expect(section).toHaveTextContent('★ 4.5 (تقييمان)')
    expect(await within(section).findByText('نظيفة وهادئة')).toBeInTheDocument()
    expect(within(section).getByRole('article', { name: 'تقييم عبد الله' })).toBeInTheDocument()
    expect(within(screen.getByRole('article', { name: 'تقييم ليلى' })).getByText('أخفى المدير هذا التعليق.')).toBeInTheDocument()
    expect(within(section).getByRole('link', { name: 'سجّل الدخول' })).toBeInTheDocument()
    expect(screen.queryByRole('form', { name: 'تقييمك' })).not.toBeInTheDocument()
  })

  it('says when a service has no ratings yet', async () => {
    mockApi([
      { url: '/services/9', body: { data: { ...room, avg_rating: null, ratings_count: 0 } } },
      { url: '/services/9/ratings', body: { data: [], meta: { ...meta, total: 0 } } },
    ])
    renderRoutes(routes, { path: '/services/9' })

    expect(await screen.findByText('لا توجد تقييمات بعد.')).toBeInTheDocument()
    expect(screen.getAllByText('لا توجد تقييمات').length).toBeGreaterThan(0)
  })

  it('lets a tourist add a rating, sending no comment when left empty', async () => {
    const requests = mockService([
      { url: '/services/9/my-rating', body: { data: null } },
      { method: 'PUT', url: '/services/9/my-rating', body: { data: { ...mine, hidden_by_admin: false, stars: 5, comment: null } } },
    ])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    const form = await screen.findByRole('form', { name: 'تقييمك' })
    await userEvent.click(within(form).getByRole('radio', { name: '5 نجوم' }))
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال التقييم' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ stars: 5, comment: null }))
  })

  it('asks for the stars before sending', async () => {
    const requests = mockService([{ url: '/services/9/my-rating', body: { data: null } }])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    const form = await screen.findByRole('form', { name: 'تقييمك' })
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال التقييم' }))

    expect(await within(form).findByText('اختر عدد النجوم.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'PUT')).toBe(false)
  })

  it('locks the comment and deletion while the admin keeps the comment hidden, but saves new stars', async () => {
    const requests = mockService([
      { url: '/services/9/my-rating', body: { data: mine } },
      { method: 'PUT', url: '/services/9/my-rating', body: { data: { ...mine, stars: 4 } } },
    ])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    const form = await screen.findByRole('form', { name: 'تقييمك' })
    expect(within(form).getByText(/لا يمكنك تعديل التعليق أو حذف التقييم حتى يراجعه المدير/)).toBeInTheDocument()
    expect(within(form).getByLabelText('تعليقك (اختياري)')).toHaveValue('تعليقي')
    expect(within(form).getByLabelText('تعليقك (اختياري)')).toBeDisabled()
    expect(within(form).getByRole('button', { name: 'حذف تقييمي' })).toBeDisabled()

    await userEvent.click(within(form).getByRole('radio', { name: '4 نجوم' }))
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ التعديل' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ stars: 4 }))
  })

  it('edits and deletes a visible own rating', async () => {
    const requests = mockService([
      { url: '/services/9/my-rating', body: { data: { ...mine, hidden_by_admin: false } } },
      { method: 'PUT', url: '/services/9/my-rating', body: { data: { ...mine, hidden_by_admin: false, comment: 'تعليق جديد' } } },
      { method: 'DELETE', url: '/services/9/my-rating', status: 204 },
    ])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    const form = await screen.findByRole('form', { name: 'تقييمك' })
    const comment = within(form).getByLabelText('تعليقك (اختياري)')
    expect(comment).toBeEnabled()
    await userEvent.clear(comment)
    await userEvent.type(comment, 'تعليق جديد')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ التعديل' }))
    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ stars: 2, comment: 'تعليق جديد' }))

    await userEvent.click(within(form).getByRole('button', { name: 'حذف تقييمي' }))
    await acceptConfirm()
    await waitFor(() => expect(requests.some((request) => request.method === 'DELETE')).toBe(true))
  })

  it('does not offer rating to providers', async () => {
    mockService()
    renderRoutes(routes, { path: '/services/9', auth: makeAuth({ user: makeUser({ role: 'provider' }) }) })

    expect(await screen.findByText('نظيفة وهادئة')).toBeInTheDocument()
    expect(screen.queryByRole('form', { name: 'تقييمك' })).not.toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'سجّل الدخول' })).not.toBeInTheDocument()
  })
})

describe('service page for an unverified tourist', () => {
  it('asks for verification instead of loading the own rating or offering a complaint', async () => {
    const requests = mockService([{ url: '/services/9/my-rating', body: { data: mine } }])
    renderRoutes(routes, { path: '/services/9', auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    const section = await screen.findByRole('region', { name: 'التقييمات' })
    expect(await within(section).findByText('نظيفة وهادئة')).toBeInTheDocument()
    expect(within(section).getByRole('link', { name: 'أكّد بريدك الإلكتروني' })).toHaveAttribute('href', '/verify-email')
    expect(screen.queryByRole('button', { name: 'تقديم شكوى' })).not.toBeInTheDocument()
    expect(requests.map((request) => request.url)).not.toContain('/services/9/my-rating')
  })
})
