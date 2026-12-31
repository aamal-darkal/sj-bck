import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { MapViewProps } from '../../map/components/MapView'
import type { ServiceTemplate } from '../../templates/types'
import type { ProviderService } from '../types'
import { ProviderServicesPage } from './ProviderServicesPage'
import { EditServicePage, NewServicePage } from './ServiceEditorPages'

vi.mock('../../map/components/MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label} data-start={JSON.stringify(props.initialView ?? null)}>
      <button type="button" onClick={() => props.onMapClick?.({ latitude: 33.4, longitude: 36.2 })}>
        نقر داخل سوريا
      </button>
      <button type="button" onClick={() => props.onMapClick?.({ latitude: 30.0444, longitude: 31.2357 })}>
        نقر خارج سوريا
      </button>
    </div>
  ),
}))

const routes: RouteObject[] = [
  { path: '/provider/services', element: <ProviderServicesPage /> },
  { path: '/provider/services/new', element: <NewServicePage /> },
  { path: '/provider/services/:serviceId', element: <EditServicePage /> },
]

const auth = makeAuth({
  user: makeUser({
    role: 'provider',
    provider: {
      id: 5,
      main_category_id: 1,
      business_name: 'فندق الياسمين',
      description: '',
      governorate_id: 1,
      latitude: '33.5138000',
      longitude: '36.2765000',
      account_status: 'approved',
      review_note: null,
    },
  }),
})

const field = (id: number, field_key: string, label: string, data_type: string, is_required: boolean, options: string[] | null = null) =>
  ({ id, field_key, label, description: null, data_type, is_required, options, sort_order: id }) as NonNullable<ServiceTemplate['fields']>[number]

const roomTemplate: ServiceTemplate = {
  id: 3,
  category_id: 1,
  sub_category_id: null,
  name: 'غرفة فندقية',
  description: null,
  requires_location: true,
  fields: [
    field(1, 'room_type', 'نوع الغرفة', 'select', true, ['مفردة', 'مزدوجة']),
    field(2, 'capacity', 'السعة', 'number', true),
    field(3, 'breakfast_included', 'يشمل الفطور', 'boolean', true),
    field(4, 'check_in_time', 'وقت الدخول', 'time', false),
    field(5, 'amenities', 'المرافق', 'text', false),
  ],
}

const service: ProviderService = {
  id: 9,
  template_id: 3,
  template_name: 'غرفة فندقية',
  name: 'غرفة مزدوجة',
  price: '95.00',
  pricing_unit: 'per_night',
  latitude: '33.5100000',
  longitude: '36.2900000',
  estimated_duration_minutes: null,
  avg_rating: '4.50',
  ratings_count: 4,
  is_visible: true,
  is_in_use: true,
  interest_ids: [7],
  values: { room_type: 'مزدوجة', capacity: 2, breakfast_included: true, check_in_time: '14:00', amenities: null },
  periods: [],
}

const interests = [{ id: 7, short_name: 'إطلالات', question_text: '؟', is_active: true }]

afterEach(() => {
  vi.restoreAllMocks()
})

describe('my services', () => {
  it('lists services and offers deleting only unused ones', async () => {
    mockApi([{ url: '/provider/services', body: { data: [service, { ...service, id: 10, name: 'جناح', is_in_use: false, is_visible: false, avg_rating: null, ratings_count: 0 }] } }])
    renderRoutes(routes, { path: '/provider/services', auth })

    const used = (await screen.findByRole('link', { name: 'غرفة مزدوجة' })).closest('tr')!
    const unused = screen.getByRole('link', { name: 'جناح' }).closest('tr')!

    expect(within(used).getByText('ظاهرة')).toBeInTheDocument()
    expect(used).toHaveTextContent('★ 4.5 (4 تقييمات)')
    expect(within(unused).getByText('لا توجد تقييمات')).toBeInTheDocument()
    expect(within(used).queryByRole('button', { name: 'حذف' })).not.toBeInTheDocument()
    expect(within(unused).getByText('مخفية')).toBeInTheDocument()
    expect(within(unused).getByRole('button', { name: 'إظهار' })).toBeInTheDocument()
    expect(within(unused).getByRole('button', { name: 'حذف' })).toBeInTheDocument()
  })

  it('hides a service', async () => {
    const requests = mockApi([
      { url: '/provider/services', body: { data: [service] } },
      { method: 'PATCH', url: '/provider/services/9/visibility', body: { data: { ...service, is_visible: false } } },
    ])
    renderRoutes(routes, { path: '/provider/services', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'إخفاء' }))

    await waitFor(() => expect(requests.find((request) => request.method === 'PATCH')?.data).toEqual({ is_visible: false }))
  })
})

describe('service form', () => {
  function mockNew(extra: Parameters<typeof mockApi>[0] = []) {
    return mockApi([
      { url: '/provider/service-templates', body: { data: [roomTemplate] } },
      { url: '/interests', body: { data: interests } },
      { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }, { id: 3, name: 'حلب' }] } },
      ...extra,
    ])
  }

  it('builds inputs from the chosen template and starts at the provider location', async () => {
    mockNew()
    renderRoutes(routes, { path: '/provider/services/new', auth })

    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')

    expect(screen.getByLabelText('نوع الغرفة *').tagName).toBe('SELECT')
    expect(screen.getByLabelText('السعة *')).toHaveAttribute('type', 'number')
    expect(screen.getByLabelText('يشمل الفطور')).toHaveAttribute('type', 'checkbox')
    expect(screen.getByLabelText('وقت الدخول')).toHaveAttribute('type', 'time')
    expect(screen.queryByLabelText('خط العرض')).not.toBeInTheDocument()
    expect(screen.queryByLabelText('خط الطول')).not.toBeInTheDocument()
    expect(screen.getByText('تم تحديد الموقع.')).toBeInTheDocument()
    expect(screen.getByText('الموقع *')).toBeInTheDocument()
  })

  it('adjusts the location by tapping the map and sends it', async () => {
    const requests = mockNew([
      { method: 'POST', url: '/provider/services', status: 201, body: { data: { ...service, id: 12 } } },
      { url: '/provider/services/12', body: { data: { ...service, id: 12 } } },
    ])
    renderRoutes(routes, { path: '/provider/services/new', auth })
    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')
    await userEvent.type(screen.getByLabelText('اسم الخدمة *'), 'غرفة')
    await userEvent.type(screen.getByLabelText('السعر (دولار) *'), '70')
    await userEvent.selectOptions(screen.getByLabelText('وحدة التسعير *'), 'per_night')
    await userEvent.selectOptions(screen.getByLabelText('نوع الغرفة *'), 'مفردة')
    await userEvent.type(screen.getByLabelText('السعة *'), '1')
    await waitFor(() => expect(screen.getByLabelText('المحافظة')).toHaveValue('1'))
    await userEvent.selectOptions(screen.getByLabelText('المحافظة'), '3')

    await userEvent.click(screen.getByRole('button', { name: 'تعديل الموقع على الخريطة' }))
    expect(screen.getByRole('region')).toHaveAttribute('data-start', JSON.stringify({ latitude: 33.5138, longitude: 36.2765, zoom: 13 }))
    expect(screen.queryByRole('button', { name: 'إزالة الموقع' })).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ governorate_id: 3, latitude: 33.4, longitude: 36.2 })
  })

  it('lets the location be removed when the template does not require one, and requires it otherwise', async () => {
    const optionalTemplate = { ...roomTemplate, requires_location: false, fields: [] }
    const requests = mockApi([
      { url: '/provider/service-templates', body: { data: [optionalTemplate] } },
      { url: '/interests', body: { data: interests } },
      { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }, { id: 3, name: 'حلب' }] } },
      { method: 'POST', url: '/provider/services', status: 201, body: { data: { ...service, id: 12 } } },
      { url: '/provider/services/12', body: { data: { ...service, id: 12 } } },
    ])
    renderRoutes(routes, { path: '/provider/services/new', auth })
    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')
    await userEvent.type(screen.getByLabelText('اسم الخدمة *'), 'جولة')
    await userEvent.type(screen.getByLabelText('السعر (دولار) *'), '20')
    await userEvent.selectOptions(screen.getByLabelText('وحدة التسعير *'), 'per_night')

    expect(screen.getByText('الموقع (اختياري)')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إزالة الموقع' }))
    expect(screen.getByText('لم يُحدد موقع.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ latitude: null, longitude: null })
  })

  it('asks for a location when the template requires one and none is set', async () => {
    const requests = mockApi([
      { url: '/provider/service-templates', body: { data: [roomTemplate] } },
      { url: '/interests', body: { data: interests } },
      { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }, { id: 3, name: 'حلب' }] } },
    ])
    renderRoutes(routes, { path: '/provider/services/new', auth: makeAuth({ user: makeUser({ role: 'provider', provider: { ...auth.user!.provider!, latitude: null, longitude: null } }) }) })
    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')
    await userEvent.type(screen.getByLabelText('اسم الخدمة *'), 'غرفة')
    await userEvent.type(screen.getByLabelText('السعر (دولار) *'), '70')
    await userEvent.selectOptions(screen.getByLabelText('وحدة التسعير *'), 'per_night')
    await userEvent.selectOptions(screen.getByLabelText('نوع الغرفة *'), 'مفردة')
    await userEvent.type(screen.getByLabelText('السعة *'), '1')

    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))

    expect(await screen.findByText('الموقع مطلوب لهذه الخدمة.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })

  it('describes the treatment of a medical service in phases', async () => {
    const lasik: ServiceTemplate = { ...roomTemplate, name: 'تصحيح بصر', requires_treatment: true, fields: [] }
    const requests = mockApi([
      { url: '/provider/service-templates', body: { data: [lasik] } },
      { url: '/interests', body: { data: interests } },
      { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }] } },
      { method: 'POST', url: '/provider/services', status: 201, body: { data: { ...service, id: 12 } } },
      { url: '/provider/services/12', body: { data: { ...service, id: 12 } } },
    ])
    renderRoutes(routes, { path: '/provider/services/new', auth })
    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')
    await userEvent.type(screen.getByLabelText('اسم الخدمة *'), 'ليزك')
    await userEvent.type(screen.getByLabelText('السعر (دولار) *'), '600')
    await userEvent.selectOptions(screen.getByLabelText('وحدة التسعير *'), 'fixed')

    expect(screen.getByText(/أدخل أسوأ حالة متوقعة/)).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'حذف المرحلة 1' })).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))
    expect(await screen.findByText('أدخل عدد أيام بين 1 و365.')).toBeInTheDocument()
    expect(screen.getByText('اختر أعلى نشاط مسموح.')).toBeInTheDocument()

    const phase = (number: number) => within(screen.getByRole('group', { name: `المرحلة ${number}` }))
    await userEvent.type(phase(1).getByLabelText('عدد الأيام *'), '1')
    await userEvent.selectOptions(phase(1).getByLabelText('أعلى نشاط مسموح *'), 'ولا نشاط (راحة تامة)')
    await userEvent.click(screen.getByRole('button', { name: 'إضافة مرحلة' }))
    await userEvent.type(phase(2).getByLabelText('عدد الأيام *'), '3')
    await userEvent.selectOptions(phase(2).getByLabelText('أعلى نشاط مسموح *'), 'هادئ')
    expect(screen.getByText('مجموع أيام العلاج: 4')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({
      treatment_phases: [
        { days: 1, max_activity: null },
        { days: 3, max_activity: 'calm' },
      ],
    })
  })

  it('asks for no treatment when the template needs none', async () => {
    mockNew()
    renderRoutes(routes, { path: '/provider/services/new', auth })
    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')

    expect(screen.queryByText('فترة العلاج *')).not.toBeInTheDocument()
  })

  it('checks required template fields before sending', async () => {
    const requests = mockNew()
    renderRoutes(routes, { path: '/provider/services/new', auth })

    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))

    expect(await screen.findByText('حقل نوع الغرفة مطلوب.')).toBeInTheDocument()
    expect(screen.getByText('حقل السعة مطلوب.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })

  it('creates a service with typed values and opens it', async () => {
    const requests = mockNew([
      { method: 'POST', url: '/provider/services', status: 201, body: { data: { ...service, id: 12 } } },
      { url: '/provider/services/12', body: { data: { ...service, id: 12 } } },
    ])
    const { router } = renderRoutes(routes, { path: '/provider/services/new', auth })

    await userEvent.selectOptions(await screen.findByLabelText('قالب الخدمة'), '3')
    await userEvent.type(screen.getByLabelText('اسم الخدمة *'), 'غرفة مفردة')
    await userEvent.type(screen.getByLabelText('السعر (دولار) *'), '70.5')
    await userEvent.selectOptions(screen.getByLabelText('وحدة التسعير *'), 'per_night')
    await userEvent.selectOptions(screen.getByLabelText('نوع الغرفة *'), 'مفردة')
    await userEvent.type(screen.getByLabelText('السعة *'), '1')
    await userEvent.click(await screen.findByLabelText('إطلالات'))
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخدمة' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/provider/services/12'))
    expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
      template_id: 3,
      name: 'غرفة مفردة',
      price: 70.5,
      pricing_unit: 'per_night',
      governorate_id: 1,
      latitude: 33.5138,
      longitude: 36.2765,
      estimated_duration_minutes: null,
      activity_level: null,
      interest_ids: [7],
      values: { room_type: 'مفردة', capacity: 1, breakfast_included: false, check_in_time: null, amenities: null },
    })
  })

  it('fills the edit form with the saved values and shows server errors on the template field', async () => {
    mockApi([
      { url: '/provider/services/9', body: { data: service } },
      { url: '/provider/service-templates', body: { data: [roomTemplate] } },
      { url: '/interests', body: { data: interests } },
      { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }, { id: 3, name: 'حلب' }] } },
      {
        method: 'PUT',
        url: '/provider/services/9',
        status: 422,
        body: { errors: { 'values.room_type': ['قيمة نوع الغرفة المختارة غير صالحة.'] } },
      },
    ])
    renderRoutes(routes, { path: '/provider/services/9', auth })

    expect(await screen.findByLabelText('السعة *')).toHaveValue(2)
    expect(screen.getByLabelText('يشمل الفطور')).toBeChecked()
    expect(screen.getByText('تم تحديد الموقع.')).toBeInTheDocument()
    expect(await screen.findByLabelText('إطلالات')).toBeChecked()

    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    expect(await screen.findByText('قيمة نوع الغرفة المختارة غير صالحة.')).toBeInTheDocument()
    expect(screen.getByLabelText('نوع الغرفة *')).toHaveAttribute('aria-invalid', 'true')
  })

  it('explains when the service template is no longer available', async () => {
    mockApi([
      { url: '/provider/services/9', body: { data: service } },
      { url: '/provider/service-templates', body: { data: [] } },
    ])
    renderRoutes(routes, { path: '/provider/services/9', auth })

    expect(await screen.findByText(/لم يعد متاحاً لتصنيفك/)).toBeInTheDocument()
  })
})
