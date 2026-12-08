import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Category } from '../../catalog/types'
import type { ServiceTemplate, TemplateField } from '../../templates/types'
import { TemplateEditorPage } from './TemplateEditorPage'
import { TemplatesPage } from './TemplatesPage'

const routes: RouteObject[] = [
  { path: '/admin/catalog/templates', element: <TemplatesPage /> },
  { path: '/admin/catalog/templates/:templateId', element: <TemplateEditorPage /> },
]

const admin = makeAuth({ user: makeUser({ role: 'admin' }) })

const categories: Category[] = [
  {
    id: 1,
    name: 'فندق',
    trip_types: [],
    offers_group_trips: false,
    sub_categories: [{ id: 11, category_id: 1, name: 'شقق فندقية' }],
  },
  { id: 2, name: 'مطعم', offers_group_trips: false, trip_types: [], sub_categories: [] },
]

const roomType: TemplateField = {
  id: 101,
  field_key: 'room_type',
  label: 'نوع الغرفة',
  description: null,
  data_type: 'select',
  is_required: true,
  options: ['مفردة', 'مزدوجة'],
  sort_order: 0,
  is_in_use: true,
}

const capacity: TemplateField = {
  ...roomType,
  id: 102,
  field_key: 'capacity',
  label: 'السعة',
  data_type: 'number',
  options: null,
  sort_order: 1,
  is_in_use: false,
}

const room: ServiceTemplate = {
  id: 5,
  category_id: 1,
  category_name: 'فندق',
  sub_category_id: null,
  sub_category_name: null,
  name: 'غرفة فندقية',
  description: 'تُحجز بالليلة.',
  requires_location: true,
  fields_count: 2,
  services_count: 3,
  fields: [roomType, capacity],
}

afterEach(() => {
  vi.restoreAllMocks()
})

describe('templates list', () => {
  it('lists templates and only offers deleting unused ones', async () => {
    const unused = { ...room, id: 6, name: 'جناح', services_count: 0 }
    mockApi([
      { url: '/categories', body: { data: categories } },
      { url: '/admin/service-templates', body: { data: [room, unused] } },
    ])
    renderRoutes(routes, { path: '/admin/catalog/templates', auth: admin })

    const usedRow = (await screen.findByRole('link', { name: 'غرفة فندقية' })).closest('tr')!
    const unusedRow = screen.getByRole('link', { name: 'جناح' }).closest('tr')!

    expect(within(usedRow).queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument()
    expect(within(unusedRow).getByRole('button', { name: 'حذف' })).toBeInTheDocument()
  })

  it('filters by category', async () => {
    const requests = mockApi([
      { url: '/categories', body: { data: categories } },
      { url: '/admin/service-templates', body: { data: [room] } },
    ])
    renderRoutes(routes, { path: '/admin/catalog/templates', auth: admin })

    const filter = await screen.findByLabelText('عرض قوالب التصنيف')
    await within(filter).findByRole('option', { name: 'مطعم' })
    await userEvent.selectOptions(filter, '2')

    await waitFor(() => expect(requests.at(-1)?.params).toEqual({ category_id: 2 }))
  })

  it('creates a template with a sub-category of the chosen category and opens it', async () => {
    const requests = mockApi([
      { url: '/categories', body: { data: categories } },
      { url: '/admin/service-templates', body: { data: [] } },
      { method: 'POST', url: '/admin/service-templates', status: 201, body: { data: { ...room, id: 9, fields: [] } } },
      { url: '/admin/service-templates/9', body: { data: { ...room, id: 9, fields: [] } } },
    ])
    const { router } = renderRoutes(routes, { path: '/admin/catalog/templates', auth: admin })

    await userEvent.selectOptions(await screen.findByLabelText('التصنيف الرئيسي'), '1')
    await userEvent.selectOptions(screen.getByLabelText('التصنيف الفرعي'), '11')
    await userEvent.type(screen.getByLabelText('اسم القالب'), 'شقة فندقية')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/admin/catalog/templates/9'))
    expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
      category_id: 1,
      sub_category_id: 11,
      name: 'شقة فندقية',
      description: null,
      requires_location: true,
    })
  })
})

describe('template editor', () => {
  function renderEditor(extraRoutes: Parameters<typeof mockApi>[0] = []) {
    const requests = mockApi([
      { url: '/categories', body: { data: categories } },
      { url: '/admin/service-templates/5', body: { data: room } },
      ...extraRoutes,
    ])
    renderRoutes(routes, { path: '/admin/catalog/templates/5', auth: admin })
    return requests
  }

  it('locks the category of a template in use', async () => {
    renderEditor()

    expect(await screen.findByText('لا يمكن تغيير تصنيف هذا القالب لأن خدمات تستخدمه.')).toBeInTheDocument()
    expect(screen.getByLabelText('التصنيف الرئيسي')).toBeDisabled()
  })

  it('moves a field down by saving the whole new order', async () => {
    const requests = renderEditor([{ method: 'PUT', url: '/admin/service-templates/5/field-order', body: { data: room } }])

    await userEvent.click(await screen.findByRole('button', { name: 'نقل نوع الغرفة للأسفل' }))

    await waitFor(() => expect(requests.find((request) => request.url.endsWith('/field-order'))?.data).toEqual({ field_ids: [102, 101] }))
    expect(screen.getByRole('button', { name: 'نقل نوع الغرفة للأعلى' })).toBeDisabled()
  })

  it('locks the key and type of a field in use and hides its delete button', async () => {
    renderEditor()

    const row = (await screen.findByText('room_type')).closest('tr')!
    expect(within(row).queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument()

    await userEvent.click(within(row).getByRole('button', { name: 'تعديل' }))

    expect(screen.getByLabelText('مفتاح الحقل')).toHaveAttribute('readonly')
    expect(screen.getByLabelText('نوع البيانات')).toBeDisabled()
    expect(screen.getByLabelText('الخيارات')).toHaveValue('مفردة\nمزدوجة')
  })

  it('adds a select field with one option per line', async () => {
    const requests = renderEditor([{ method: 'POST', url: '/admin/service-templates/5/fields', status: 201, body: { data: capacity } }])
    await screen.findByText('room_type')

    await userEvent.type(screen.getByLabelText('عنوان الحقل'), 'الإطلالة')
    await userEvent.type(screen.getByLabelText('مفتاح الحقل'), 'view')
    await userEvent.selectOptions(screen.getByLabelText('نوع البيانات'), 'select')
    await userEvent.type(screen.getByLabelText('الخيارات'), 'بحر{enter}{enter} جبل {enter}')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
        field_key: 'view',
        label: 'الإطلالة',
        description: null,
        data_type: 'select',
        is_required: false,
        options: ['بحر', 'جبل'],
      }),
    )
  })

  it('validates the field key and select options before sending', async () => {
    const requests = renderEditor()
    await screen.findByText('room_type')

    await userEvent.type(screen.getByLabelText('عنوان الحقل'), 'الإطلالة')
    await userEvent.type(screen.getByLabelText('مفتاح الحقل'), 'View Type')
    await userEvent.selectOptions(screen.getByLabelText('نوع البيانات'), 'select')
    await userEvent.type(screen.getByLabelText('الخيارات'), 'بحر{enter}بحر')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة' }))

    expect(await screen.findByText(/يبدأ المفتاح بحرف لاتيني صغير/)).toBeInTheDocument()
    expect(screen.getByText('لا يجوز تكرار الخيارات.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })

  it('shows the server error when an option in use is removed', async () => {
    renderEditor([
      {
        method: 'PUT',
        url: '/admin/template-fields/101',
        status: 422,
        body: { errors: { options: ['لا يمكن حذف خيارات تستخدمها خدمات: مزدوجة'] } },
      },
    ])

    const row = (await screen.findByText('room_type')).closest('tr')!
    await userEvent.click(within(row).getByRole('button', { name: 'تعديل' }))
    await userEvent.clear(screen.getByLabelText('الخيارات'))
    await userEvent.type(screen.getByLabelText('الخيارات'), 'مفردة')
    await userEvent.click(screen.getAllByRole('button', { name: 'حفظ التعديل' }).at(-1)!)

    expect(await screen.findByText('لا يمكن حذف خيارات تستخدمها خدمات: مزدوجة')).toBeInTheDocument()
  })
})
