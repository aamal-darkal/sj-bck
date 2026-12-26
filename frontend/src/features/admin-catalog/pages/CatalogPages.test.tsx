import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Category } from '../../catalog/types'
import { CategoriesPage, ComplaintReasonsPage, InterestsPage, TransportModesPage } from './CatalogPages'

const routes: RouteObject[] = [
  { path: '/categories', element: <CategoriesPage /> },
  { path: '/interests', element: <InterestsPage /> },
  { path: '/transport-modes', element: <TransportModesPage /> },
  { path: '/complaint-reasons', element: <ComplaintReasonsPage /> },
]

const admin = makeAuth({ user: makeUser({ role: 'admin' }) })

afterEach(() => {
  vi.restoreAllMocks()
})

const hospital: Category = {
  id: 3,
  name: 'مشفى',
  offers_group_trips: false,
  trip_types: [{ trip_type: 'medical', is_anchor: true }],
  sub_categories: [{ id: 31, category_id: 3, name: 'مشفى عيون' }],
}

describe('categories page', () => {
  it('creates a category with its trip types and anchor flag', async () => {
    const requests = mockApi([
      { url: '/categories', body: { data: [] } },
      { method: 'POST', url: '/admin/categories', body: { data: hospital } },
    ])
    renderRoutes(routes, { path: '/categories', auth: admin })

    await userEvent.type(screen.getByLabelText('اسم التصنيف'), 'مشفى')
    await userEvent.click(screen.getByLabelText('علاجية'))
    await userEvent.click(screen.getByLabelText('تصنيف محوري في الرحلات العلاجية'))
    await userEvent.click(screen.getByLabelText('سياحية'))
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
        name: 'مشفى',
        offers_group_trips: false,
        trip_types: [
          { trip_type: 'tourism', is_anchor: false },
          { trip_type: 'medical', is_anchor: true },
        ],
      }),
    )
  })

  it('offers no anchor option for tourism and requires a trip type', async () => {
    const requests = mockApi([{ url: '/categories', body: { data: [] } }])
    renderRoutes(routes, { path: '/categories', auth: admin })

    expect(screen.queryByLabelText(/محوري في الرحلات السياحية/)).not.toBeInTheDocument()

    await userEvent.type(screen.getByLabelText('اسم التصنيف'), 'متحف')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    expect(await screen.findByText('اختر نوع رحلة واحداً على الأقل.')).toBeInTheDocument()
    expect(requests.filter((request) => request.method === 'POST')).toHaveLength(0)
  })

  it('edits a category with its current values filled in', async () => {
    const requests = mockApi([
      { url: '/categories', body: { data: [hospital] } },
      { method: 'PUT', url: '/admin/categories/3', body: { data: hospital } },
    ])
    renderRoutes(routes, { path: '/categories', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'تعديل التصنيف' }))
    const name = screen.getByLabelText('اسم التصنيف')
    expect(name).toHaveValue('مشفى')
    expect(screen.getByLabelText('تصنيف محوري في الرحلات العلاجية')).toBeChecked()

    await userEvent.clear(name)
    await userEvent.type(name, 'مشفى تخصصي')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toMatchObject({ name: 'مشفى تخصصي' }))
  })

  it('marks a category that publishes group trips and shows it on the card', async () => {
    const office: Category = { ...hospital, id: 4, name: 'مكتب سياحي', offers_group_trips: true, trip_types: [{ trip_type: 'tourism', is_anchor: false }], sub_categories: [] }
    const requests = mockApi([
      { url: '/categories', body: { data: [office] } },
      { method: 'PUT', url: '/admin/categories/4', body: { data: office } },
    ])
    renderRoutes(routes, { path: '/categories', auth: admin })

    expect(await screen.findByText('رحلات جماعية')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'تعديل التصنيف' }))
    const flag = screen.getByLabelText(/نشر رحلات جماعية/)
    expect(flag).toBeChecked()

    await userEvent.click(flag)
    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toMatchObject({ offers_group_trips: false }))
  })

  it('shows the refusal when the flag is removed from a category whose providers have trips', async () => {
    const office: Category = { ...hospital, id: 4, name: 'مكتب سياحي', offers_group_trips: true }
    mockApi([
      { url: '/categories', body: { data: [office] } },
      { method: 'PUT', url: '/admin/categories/4', status: 409, body: { message: 'لا يمكن إلغاء رحلات المجموعات لهذا التصنيف لأن لدى مزوديه رحلات منشورة.' } },
    ])
    renderRoutes(routes, { path: '/categories', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'تعديل التصنيف' }))
    await userEvent.click(screen.getByLabelText(/نشر رحلات جماعية/))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    expect(await screen.findByText('لا يمكن إلغاء رحلات المجموعات لهذا التصنيف لأن لدى مزوديه رحلات منشورة.')).toBeInTheDocument()
  })

  it('explains why a category in use cannot be deleted', async () => {
    mockApi([
      { url: '/categories', body: { data: [hospital] } },
      {
        method: 'DELETE',
        url: '/admin/categories/3',
        status: 409,
        body: { message: 'لا يمكن حذف التصنيف لأنه مستخدم من قبل مزودين أو قوالب خدمات.' },
      },
    ])
    renderRoutes(routes, { path: '/categories', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'حذف التصنيف' }))
    await acceptConfirm()

    expect(await screen.findByText('لا يمكن حذف التصنيف لأنه مستخدم من قبل مزودين أو قوالب خدمات.')).toBeInTheDocument()
  })

  it('adds a sub-category to its category', async () => {
    const requests = mockApi([
      { url: '/categories', body: { data: [hospital] } },
      { method: 'POST', url: '/admin/categories/3/sub-categories', body: { data: { id: 32, category_id: 3, name: 'مشفى قلبية' } } },
    ])
    renderRoutes(routes, { path: '/categories', auth: admin })

    const list = await screen.findByRole('list', { name: 'التصنيفات الفرعية لـ مشفى' })
    expect(within(list).getByText('مشفى عيون')).toBeInTheDocument()

    const name = screen.getByLabelText('تصنيف فرعي جديد')
    await userEvent.type(name, 'مشفى قلبية')
    await userEvent.click(within(name.closest('form')!).getByRole('button', { name: 'إضافة' }))

    await waitFor(() => expect(requests.find((request) => request.url.endsWith('/sub-categories'))?.data).toEqual({ name: 'مشفى قلبية' }))
  })
})

describe('reference data pages', () => {
  it('splits a long list into pages and opens the page of a new record', async () => {
    const reasons = Array.from({ length: 11 }, (_, index) => ({ id: index + 1, label: `سبب رقم ${index + 1}` }))
    const list = { url: '/complaint-reasons', body: { data: reasons } }
    mockApi([list, { method: 'POST', url: '/admin/complaint-reasons', body: { data: {} } }])
    renderRoutes(routes, { path: '/complaint-reasons', auth: admin })

    expect(await screen.findByText('سبب رقم 10')).toBeInTheDocument()
    expect(screen.queryByText('سبب رقم 11')).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'التالي' }))
    expect(screen.getByText('سبب رقم 11')).toBeInTheDocument()
    expect(screen.queryByText('سبب رقم 10')).not.toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'السابق' }))
    list.body = { data: [...reasons, { id: 12, label: 'سبب جديد' }] }
    await userEvent.type(screen.getByLabelText('السبب'), 'سبب جديد')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    expect(await screen.findByRole('cell', { name: 'سبب جديد' })).toBeInTheDocument()
  })

  it('lists interests including inactive ones and edits one', async () => {
    const requests = mockApi([
      {
        url: '/admin/interests',
        body: { data: [{ id: 1, short_name: 'غوص', question_text: 'هل تحب الغوص؟', is_active: false }] },
      },
      { method: 'PUT', url: '/admin/interests/1', body: { data: {} } },
    ])
    renderRoutes(routes, { path: '/interests', auth: admin })

    expect(await screen.findByText('موقوف')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'تعديل' }))
    await userEvent.click(screen.getByLabelText('مفعّل'))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({
        short_name: 'غوص',
        question_text: 'هل تحب الغوص؟',
        is_active: true,
      }),
    )
  })

  it('validates the price per km and sends it as a number', async () => {
    const requests = mockApi([
      { url: '/transport-modes', body: { data: [] } },
      { method: 'POST', url: '/admin/transport-modes', body: { data: {} } },
    ])
    renderRoutes(routes, { path: '/transport-modes', auth: admin })

    await userEvent.type(screen.getByLabelText('الاسم'), 'سيارة أجرة')
    await userEvent.type(screen.getByLabelText('سعر الكيلومتر للمركبة الواحدة (دولار)'), '-1')
    await userEvent.type(screen.getByLabelText('السعة (عدد الركاب في المركبة)'), '0')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))
    expect(await screen.findByText('أدخل سعراً موجباً بمنزلتين عشريتين على الأكثر.')).toBeInTheDocument()
    expect(screen.getByText('أدخل عدداً صحيحاً من 1 إلى 100.')).toBeInTheDocument()

    await userEvent.clear(screen.getByLabelText('سعر الكيلومتر للمركبة الواحدة (دولار)'))
    await userEvent.type(screen.getByLabelText('سعر الكيلومتر للمركبة الواحدة (دولار)'), '0.45')
    await userEvent.clear(screen.getByLabelText('السعة (عدد الركاب في المركبة)'))
    await userEvent.type(screen.getByLabelText('السعة (عدد الركاب في المركبة)'), '4')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'POST')?.data).toEqual({ name: 'سيارة أجرة', price_per_km: 0.45, capacity: 4 }))
  })

  it('shows a taken complaint reason from the server on the field', async () => {
    mockApi([
      { url: '/complaint-reasons', body: { data: [] } },
      { method: 'POST', url: '/admin/complaint-reasons', status: 422, body: { errors: { label: ['قيمة السبب مستخدمة مسبقاً.'] } } },
    ])
    renderRoutes(routes, { path: '/complaint-reasons', auth: admin })

    await userEvent.type(screen.getByLabelText('السبب'), 'خدمة سيئة')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    expect(await screen.findByText('قيمة السبب مستخدمة مسبقاً.')).toBeInTheDocument()
  })

  it('deletes a complaint reason after confirmation', async () => {
    const requests = mockApi([
      { url: '/complaint-reasons', body: { data: [{ id: 4, label: 'تأخر في الخدمة' }] } },
      { method: 'DELETE', url: '/admin/complaint-reasons/4', status: 204 },
    ])
    renderRoutes(routes, { path: '/complaint-reasons', auth: admin })

    await userEvent.click(await screen.findByRole('button', { name: 'حذف' }))
    await acceptConfirm()

    await waitFor(() => expect(requests.some((request) => request.method === 'DELETE')).toBe(true))
  })
})
