import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { AdminComplaint } from '../types'
import { AdminComplaintPage, AdminComplaintsPage } from './AdminComplaintPages'

const routes: RouteObject[] = [
  { path: '/admin/complaints', element: <AdminComplaintsPage /> },
  { path: '/admin/complaints/:complaintId', element: <AdminComplaintPage /> },
]

const auth = makeAuth({ user: makeUser({ role: 'admin' }) })

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

const complaint: AdminComplaint = {
  id: 4,
  type: 'service',
  user: { id: 5, name: 'سارة أحمد', email: 'sara@example.com' },
  service: { id: 9, name: 'غرفة مزدوجة', is_visible: true },
  provider: { id: 2, user_id: 7, email: 'hotel@example.com', name: 'فندق الياسمين', account_status: 'approved' },
  reason: { id: 1, label: 'الخدمة لا تطابق الوصف' },
  text: 'الغرفة أصغر من الصور.',
  status: 'open',
  admin_note: null,
  handled_by_name: null,
  created_at: '2026-11-20T10:00:00Z',
  updated_at: '2026-11-20T10:00:00Z',
}

describe('admin complaints', () => {
  it('lists complaints and filters them by status', async () => {
    const requests = mockApi([{ url: '/admin/complaints', body: { data: [complaint], meta } }])
    renderRoutes(routes, { path: '/admin/complaints', auth })

    const row = (await screen.findByRole('link', { name: 'غرفة مزدوجة' })).closest('tr')!
    expect(within(row).getByText('فندق الياسمين')).toBeInTheDocument()
    expect(within(row).getByText('قيد المراجعة')).toBeInTheDocument()

    await userEvent.selectOptions(screen.getByLabelText('الحالة'), 'مرفوضة')

    await waitFor(() => expect(requests.some((request) => (request.params as { status?: string }).status === 'rejected')).toBe(true))
  })

  it('shows which type each complaint is', async () => {
    const aboutProvider: AdminComplaint = { ...complaint, id: 5, type: 'provider', service: null }
    mockApi([{ url: '/admin/complaints', body: { data: [complaint, aboutProvider], meta } }])
    renderRoutes(routes, { path: '/admin/complaints', auth })

    const serviceRow = (await screen.findByRole('link', { name: 'غرفة مزدوجة' })).closest('tr')!
    expect(within(serviceRow).getByText('خدمة')).toBeInTheDocument()
    const providerRow = screen.getByRole('link', { name: 'فندق الياسمين' }).closest('tr')!
    expect(within(providerRow).getByText('مزوّد')).toBeInTheDocument()
  })

  it('shows a complaint about a provider without a service', async () => {
    mockApi([{ url: '/admin/complaints/4', body: { data: { ...complaint, type: 'provider', service: null } } }])
    renderRoutes(routes, { path: '/admin/complaints/4', auth })

    expect(await screen.findByText('نوع الشكوى: على مزوّد')).toBeInTheDocument()
    expect(screen.getByRole('heading', { name: 'شكوى عن فندق الياسمين' })).toBeInTheDocument()
    expect(screen.queryByText(/^الخدمة:/)).not.toBeInTheDocument()
  })

  it('filters by provider from a link and can clear it', async () => {
    const requests = mockApi([{ url: '/admin/complaints', body: { data: [complaint], meta } }])
    renderRoutes(routes, { path: '/admin/complaints?provider_id=2&provider_name=فندق الياسمين', auth })

    expect(await screen.findByText('المزوّد: فندق الياسمين')).toBeInTheDocument()
    expect((requests[0].params as { provider_id?: number }).provider_id).toBe(2)

    await userEvent.click(screen.getByRole('button', { name: 'كل المزودين' }))

    expect(screen.queryByText('المزوّد: فندق الياسمين')).not.toBeInTheDocument()
  })

  it('links to the provider account and labels the note as visible to the tourist', async () => {
    mockApi([{ url: '/admin/complaints/4', body: { data: complaint } }])
    renderRoutes(routes, { path: '/admin/complaints/4', auth })

    expect(await screen.findByRole('link', { name: 'فتح حساب المزوّد في إدارة المستخدمين' })).toHaveAttribute(
      'href',
      '/admin/users?search=hotel%40example.com',
    )
    expect(screen.getByLabelText('ملاحظة للسائح (تظهر له)')).toBeInTheDocument()
  })

  it('needs a note to reject', async () => {
    const requests = mockApi([{ url: '/admin/complaints/4', body: { data: complaint } }])
    renderRoutes(routes, { path: '/admin/complaints/4', auth })

    const form = await screen.findByRole('form', { name: 'إغلاق الشكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('النتيجة'), 'rejected')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ وإغلاق الشكوى' }))

    expect(await within(form).findByText('اكتب ملاحظة للسائح عند رفض الشكوى.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'PATCH')).toBe(false)
  })

  it('resolves a complaint and shows it closed', async () => {
    const requests = mockApi([
      { url: '/admin/complaints/4', body: { data: complaint } },
      {
        method: 'PATCH',
        url: '/admin/complaints/4',
        body: { data: { ...complaint, status: 'resolved', admin_note: 'تم إنذار المزوّد.', handled_by_name: 'المدير' } },
      },
    ])
    renderRoutes(routes, { path: '/admin/complaints/4', auth })

    const form = await screen.findByRole('form', { name: 'إغلاق الشكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('النتيجة'), 'resolved')
    await userEvent.type(within(form).getByLabelText('ملاحظة للسائح (تظهر له)'), 'تم إنذار المزوّد.')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ وإغلاق الشكوى' }))

    expect(await screen.findByText(/أُغلقت الشكوى \(تمت المعالجة\) بواسطة المدير/)).toBeInTheDocument()
    expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ status: 'resolved', admin_note: 'تم إنذار المزوّد.' })
    expect(screen.queryByRole('form', { name: 'إغلاق الشكوى' })).not.toBeInTheDocument()
  })

  it('shows the error when another admin closed it first', async () => {
    mockApi([
      { url: '/admin/complaints/4', body: { data: complaint } },
      { method: 'PATCH', url: '/admin/complaints/4', status: 409, body: { message: 'هذه الشكوى مغلقة بالفعل.' } },
    ])
    renderRoutes(routes, { path: '/admin/complaints/4', auth })

    const form = await screen.findByRole('form', { name: 'إغلاق الشكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('النتيجة'), 'resolved')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ وإغلاق الشكوى' }))

    expect(await within(form).findByRole('alert')).toHaveTextContent('هذه الشكوى مغلقة بالفعل.')
  })

  it('shows why an admin cannot handle their own complaint', async () => {
    mockApi([
      { url: '/admin/complaints/4', body: { data: complaint } },
      { method: 'PATCH', url: '/admin/complaints/4', status: 403, body: { message: 'لا يمكنك معالجة شكوى قدّمتها بنفسك؛ يعالجها مدير آخر.' } },
    ])
    renderRoutes(routes, { path: '/admin/complaints/4', auth })

    const form = await screen.findByRole('form', { name: 'إغلاق الشكوى' })
    await userEvent.selectOptions(within(form).getByLabelText('النتيجة'), 'resolved')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ وإغلاق الشكوى' }))

    expect(await within(form).findByRole('alert')).toHaveTextContent('لا يمكنك معالجة شكوى قدّمتها بنفسك؛ يعالجها مدير آخر.')
  })
})
