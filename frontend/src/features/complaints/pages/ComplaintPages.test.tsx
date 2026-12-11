import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { ServiceDetailPage } from '../../services/pages/ServiceDetailPage'
import type { ServiceDetail } from '../../services/types'
import type { Complaint } from '../types'
import { MyComplaintsPage } from './MyComplaintsPage'

const routes: RouteObject[] = [
  { path: '/services/:serviceId', element: <ServiceDetailPage /> },
  { path: '/complaints', element: <MyComplaintsPage /> },
]

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

const room: ServiceDetail = {
  id: 9,
  name: 'غرفة مزدوجة',
  provider_name: 'فندق الياسمين',
  price: '40.00',
  pricing_unit: 'per_night',
  estimated_duration_minutes: null,
  avg_rating: null,
  ratings_count: 0,
}

const complaint: Complaint = {
  id: 4,
  type: 'service',
  service: { id: 9, name: 'غرفة مزدوجة' },
  provider: { id: 2, name: 'فندق الياسمين' },
  reason: { id: 1, label: 'الخدمة لا تطابق الوصف' },
  text: 'الغرفة أصغر من الصور.',
  status: 'resolved',
  admin_note: 'تم التواصل مع الفندق.',
  created_at: '2026-11-20T10:00:00Z',
  updated_at: '2026-11-21T10:00:00Z',
}

const tourist = makeAuth({ user: makeUser() })

function mockServicePage(extra: Parameters<typeof mockApi>[0] = []) {
  return mockApi([
    { url: '/services/9', body: { data: room } },
    { url: '/services/9/ratings', body: { data: [], meta: { ...meta, total: 0 } } },
    { url: '/services/9/my-rating', body: { data: null } },
    { url: '/complaint-reasons', body: { data: [{ id: 1, label: 'الخدمة لا تطابق الوصف' }] } },
    ...extra,
  ])
}

describe('complaints', () => {
  it('files a complaint from the service page', async () => {
    const requests = mockServicePage([{ method: 'POST', url: '/complaints', status: 201, body: { data: { ...complaint, status: 'open', admin_note: null } } }])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    await userEvent.click(await screen.findByRole('button', { name: 'تقديم شكوى' }))
    const form = screen.getByRole('form', { name: 'تقديم شكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('سبب الشكوى'), await within(form).findByRole('option', { name: 'الخدمة لا تطابق الوصف' }))
    await userEvent.type(within(form).getByLabelText('نص الشكوى'), '  الغرفة أصغر من الصور.  ')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال الشكوى' }))

    expect(await screen.findByText(/وصلت شكواك إلى إدارة المنصة/)).toBeInTheDocument()
    await waitFor(() =>
      expect(requests.find((request) => request.method === 'POST')?.data).toEqual({ service_id: 9, reason_id: 1, text: 'الغرفة أصغر من الصور.' }),
    )
  })

  it('files a complaint about the provider instead of the service', async () => {
    const requests = mockApi([
      {
        url: '/services/9',
        body: { data: { ...room, provider: { id: 2, business_name: 'فندق الياسمين', main_image_url: null, contacts: [], working_hours: [], images: [] } } },
      },
      { url: '/services/9/ratings', body: { data: [], meta: { ...meta, total: 0 } } },
      { url: '/services/9/my-rating', body: { data: null } },
      { url: '/complaint-reasons', body: { data: [{ id: 1, label: 'الخدمة لا تطابق الوصف' }] } },
      { method: 'POST', url: '/complaints', status: 201, body: { data: { ...complaint, type: 'provider', service: null } } },
    ])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    await userEvent.click(await screen.findByRole('button', { name: 'تقديم شكوى' }))
    const form = screen.getByRole('form', { name: 'تقديم شكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('الشكوى على'), 'provider')
    expect(within(form).getByRole('heading', { name: 'شكوى عن: فندق الياسمين' })).toBeInTheDocument()
    await userEvent.selectOptions(within(form).getByLabelText('سبب الشكوى'), await within(form).findByRole('option', { name: 'الخدمة لا تطابق الوصف' }))
    await userEvent.type(within(form).getByLabelText('نص الشكوى'), 'تعامل سيئ.')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال الشكوى' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'POST')?.data).toEqual({ provider_id: 2, reason_id: 1, text: 'تعامل سيئ.' }))
  })

  it('marks a complaint about a provider in the list', async () => {
    mockApi([{ url: '/complaints', body: { data: [{ ...complaint, type: 'provider', service: null }], meta } }])
    renderRoutes(routes, { path: '/complaints', auth: tourist })

    const row = (await screen.findByText('تم التواصل مع الفندق.')).closest('tr')!
    expect(within(row).getByText('مزوّد')).toBeInTheDocument()
    expect(within(row).queryByRole('link')).not.toBeInTheDocument()
  })

  it('asks for a reason and a text', async () => {
    const requests = mockServicePage()
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    await userEvent.click(await screen.findByRole('button', { name: 'تقديم شكوى' }))
    const form = screen.getByRole('form', { name: 'تقديم شكوى' })
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال الشكوى' }))

    expect(await within(form).findByText('اختر سبب الشكوى.')).toBeInTheDocument()
    expect(within(form).getByText('اكتب نص الشكوى.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })

  it('shows the limit message when too many complaints were sent', async () => {
    mockServicePage([{ method: 'POST', url: '/complaints', status: 429, body: { message: 'Too Many Attempts.' } }])
    renderRoutes(routes, { path: '/services/9', auth: tourist })

    await userEvent.click(await screen.findByRole('button', { name: 'تقديم شكوى' }))
    const form = screen.getByRole('form', { name: 'تقديم شكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('سبب الشكوى'), await within(form).findByRole('option', { name: 'الخدمة لا تطابق الوصف' }))
    await userEvent.type(within(form).getByLabelText('نص الشكوى'), 'نص')
    await userEvent.click(within(form).getByRole('button', { name: 'إرسال الشكوى' }))

    expect(await within(form).findByRole('alert')).toHaveTextContent('طلبات كثيرة')
  })

  it('offers complaints to tourists only', async () => {
    mockServicePage()
    renderRoutes(routes, { path: '/services/9' })

    expect(await screen.findByRole('heading', { name: 'غرفة مزدوجة' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'تقديم شكوى' })).not.toBeInTheDocument()
  })

  it('lists the tourist complaints with the admin reply', async () => {
    mockApi([{ url: '/complaints', body: { data: [complaint], meta } }])
    renderRoutes(routes, { path: '/complaints', auth: tourist })

    const row = (await screen.findByRole('link', { name: 'غرفة مزدوجة' })).closest('tr')!
    expect(within(row).getByText('تمت المعالجة')).toBeInTheDocument()
    expect(within(row).getByText('تم التواصل مع الفندق.')).toBeInTheDocument()
    expect(within(row).getByText('الخدمة لا تطابق الوصف')).toBeInTheDocument()
  })
})
