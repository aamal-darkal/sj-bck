import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { MapViewProps } from '../../map/components/MapView'
import type { Plan, PlanItem } from '../types'
import { NewPlanPage, PlanPage, PlansPage } from './PlanPages'

vi.mock('../../map/components/MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label}>
      <button type="button" onClick={() => props.onMapClick?.({ latitude: 33.511388899, longitude: 36.306666781 })}>نقر داخل سوريا</button>
    </div>
  ),
}))

const routes: RouteObject[] = [
  { path: '/plans', element: <PlansPage /> },
  { path: '/plans/new', element: <NewPlanPage /> },
  { path: '/plans/:planId', element: <PlanPage /> },
  { path: '/bookings/:bookingId', element: <p>صفحة الحجز</p> },
]

const auth = makeAuth({ user: makeUser() })

const plan: Plan = {
  id: 7,
  title: 'رحلة إلى دمشق',
  trip_type: 'tourism',
  start_date: '2027-01-02',
  duration_days: 2,
  travellers: 2,
  budget: '50.00',
  transport_mode_id: 2,
  transport_mode: { id: 2, name: 'تكسي', price_per_km: '0.30' },
  start_latitude: '33.5138000',
  start_longitude: '36.2765000',
  cost_min: '13.62',
  cost_max: '13.98',
  items: [
    {
      id: 1,
      item_type: 'place',
      day_no: 1,
      end_day_no: null,
      sort_order: 0,
      start_time: '10:00',
      end_time: '11:00',
      place: { id: 3, name: 'قلعة دمشق', latitude: '33.51', longitude: '36.30' },
      service: null,
      distance_km_from_prev: '2.00',
      transport_cost: '0.60',
      item_cost: '6.00',
    },
  ],
  cost: {
    items_cost: 12,
    anchor_cost: null,
    transport_km: 6,
    vehicles: 1,
    transport_cost: 1.8,
    cost_min: 13.62,
    cost_max: 13.98,
    budget: '50.00',
    days: [
      {
        day_no: 1,
        date: '2027-01-02',
        legs: [
          { to_item_id: 1, to_commitment_id: null, distance_km: 2, duration_minutes: 6, cost: 0.6, approximate: false },
          { to_item_id: null, to_commitment_id: null, distance_km: 2.4, duration_minutes: 3, cost: 0.72, approximate: true },
        ],
      },
      { day_no: 2, date: '2027-01-03', legs: [] },
    ],
    warnings: [{ code: 'approximate_distance', message: 'بعض المسافات تقريبية لتعذر الوصول إلى خدمة الطرق.' }],
  },
}

const lookups = [
  { url: '/transport-modes', body: { data: [{ id: 2, name: 'تكسي', price_per_km: '0.30', capacity: 4 }] } },
  { url: '/places', body: { data: [{ id: 5, name: 'قصر العظم', governorate_name: 'دمشق' }], meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 } } },
  { url: '/services', body: { data: [{ id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق الياسمين', price: '50.00', pricing_unit: 'per_night' }], meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 } } },
]

afterEach(() => {
  vi.restoreAllMocks()
})

describe('my plans', () => {
  it('lists plans with their estimated cost', async () => {
    mockApi([{ url: '/plans', body: { data: [plan], meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 } } }])
    renderRoutes(routes, { path: '/plans', auth })

    expect(await screen.findByRole('link', { name: 'رحلة إلى دمشق' })).toBeInTheDocument()
    expect(screen.getByText('التكلفة التقديرية: 13.62–13.98 $')).toBeInTheDocument()
  })

  it('creates a plan with numbers and opens it', async () => {
    const requests = mockApi([...lookups, { method: 'POST', url: '/plans', status: 201, body: { data: plan } }, { url: '/plans/7', body: { data: plan } }])
    const { router } = renderRoutes(routes, { path: '/plans/new', auth })

    await userEvent.type(screen.getByLabelText('عنوان الخطة'), 'رحلة إلى دمشق')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-01-02')
    await userEvent.clear(screen.getByLabelText('عدد المسافرين'))
    await userEvent.type(screen.getByLabelText('عدد المسافرين'), '2')
    await userEvent.selectOptions(await screen.findByLabelText('نمط التنقل'), '2')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخطة' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/plans/7'))
    expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
      title: 'رحلة إلى دمشق',
      trip_type: 'tourism',
      start_date: '2027-01-02',
      duration_days: 3,
      travellers: 2,
      budget: null,
      transport_mode_id: 2,
      start_latitude: null,
      start_longitude: null,
    })
  })

  it('saves changed interest answers to the profile before creating the plan', async () => {
    const interests = [
      { id: 1, short_name: 'تاريخ', question_text: 'هل تهمك المواقع التاريخية؟', answer: true },
      { id: 2, short_name: 'طبيعة', question_text: 'هل تهمك الطبيعة؟', answer: null },
    ]
    const requests = mockApi([
      ...lookups,
      { url: '/profile/interests', body: { data: interests } },
      { method: 'PUT', url: '/profile/interests', body: { data: interests } },
      { method: 'POST', url: '/plans', status: 201, body: { data: plan } },
      { url: '/plans/7', body: { data: plan } },
    ])
    const { router } = renderRoutes(routes, { path: '/plans/new', auth })

    await userEvent.click(await screen.findByText('اهتماماتي (اختياري)'))
    await userEvent.click(within(screen.getByRole('radiogroup', { name: 'هل تهمك الطبيعة؟' })).getByRole('radio', { name: 'لا' }))
    await userEvent.type(screen.getByLabelText('عنوان الخطة'), 'رحلة إلى دمشق')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-01-02')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخطة' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/plans/7'))
    const writes = requests.filter((request) => request.method !== 'GET')
    expect(writes.map((request) => request.url)).toEqual(['/profile/interests', '/plans'])
    expect(writes[0].data).toEqual({
      answers: [
        { interest_id: 1, answer: true },
        { interest_id: 2, answer: false },
      ],
    })
  })

  it('leaves the profile alone when no answer changed', async () => {
    const requests = mockApi([
      ...lookups,
      { url: '/profile/interests', body: { data: [{ id: 1, short_name: 'تاريخ', question_text: 'هل تهمك المواقع التاريخية؟', answer: null }] } },
      { method: 'POST', url: '/plans', status: 201, body: { data: plan } },
      { url: '/plans/7', body: { data: plan } },
    ])
    const { router } = renderRoutes(routes, { path: '/plans/new', auth })

    await screen.findByText('اهتماماتي (اختياري)')
    await userEvent.type(screen.getByLabelText('عنوان الخطة'), 'رحلة إلى دمشق')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-01-02')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخطة' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/plans/7'))
    expect(requests.some((request) => request.method === 'PUT')).toBe(false)
  })

  it('sets the start point by tapping the map and sends it', async () => {
    const requests = mockApi([...lookups, { method: 'POST', url: '/plans', status: 201, body: { data: plan } }, { url: '/plans/7', body: { data: plan } }])
    renderRoutes(routes, { path: '/plans/new', auth })

    expect(screen.queryByLabelText('خط العرض')).not.toBeInTheDocument()
    expect(screen.queryByLabelText('خط الطول')).not.toBeInTheDocument()
    expect(screen.getByText('لم يُحدد موقع.')).toBeInTheDocument()

    await userEvent.type(screen.getByLabelText('عنوان الخطة'), 'رحلة إلى دمشق')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-01-02')
    await userEvent.click(screen.getByRole('button', { name: 'تحديد الموقع على الخريطة' }))
    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    expect(screen.getByText('تم تحديد الموقع.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخطة' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ start_latitude: 33.51139, start_longitude: 36.30667 })
  })

  it('opens the saved start point and removes it', async () => {
    const requests = mockApi([...lookups, { url: '/plans/7', body: { data: plan } }, { method: 'PUT', url: '/plans/7', body: { data: { ...plan, start_latitude: null, start_longitude: null } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'تعديل بيانات الخطة' }))
    expect(screen.getByText('تم تحديد الموقع.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إزالة الموقع' }))
    expect(screen.getByText('لم يُحدد موقع.')).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'حفظ بيانات الخطة' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'PUT')).toBe(true))
    expect(requests.find((request) => request.method === 'PUT')?.data).toMatchObject({ start_latitude: null, start_longitude: null })
  })

  it('checks travellers before sending', async () => {
    const requests = mockApi(lookups)
    renderRoutes(routes, { path: '/plans/new', auth })

    await userEvent.type(screen.getByLabelText('عنوان الخطة'), 'رحلة')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-01-02')
    await userEvent.clear(screen.getByLabelText('عدد المسافرين'))
    await userEvent.type(screen.getByLabelText('عدد المسافرين'), '60')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخطة' }))

    expect(await screen.findByText('عدد المسافرين من 1 إلى 50.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)
  })
})

describe('plan page', () => {
  it('shows the cost range, warnings, days, legs and approximate distances', async () => {
    mockApi([...lookups, { url: '/plans/7', body: { data: plan } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    expect(await screen.findByText(/من 13.62 \$ إلى 13.98 \$/)).toBeInTheDocument()
    expect(screen.getByText('بعض المسافات تقريبية لتعذر الوصول إلى خدمة الطرق.')).toBeInTheDocument()

    const dayOne = screen.getByRole('region', { name: 'اليوم 1' })
    expect(within(dayOne).getByText('قلعة دمشق')).toBeInTheDocument()
    expect(within(dayOne).getByText(/2 كم، نحو 6 دقيقة، 0.6 \$/)).toBeInTheDocument()
    expect(within(dayOne).getByText('تقريبي')).toBeInTheDocument()
    expect(within(screen.getByRole('region', { name: 'اليوم 2' })).getByText('لا توجد زيارات في هذا اليوم.')).toBeInTheDocument()
    expect(screen.queryByRole('region', { name: 'الخدمة الأساسية' })).not.toBeInTheDocument()
  })

  it('adds a place found by search to a day', async () => {
    const requests = mockApi([...lookups, { url: '/plans/7', body: { data: plan } }, { method: 'POST', url: '/plans/7/items', body: { data: plan } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    const form = await screen.findByRole('form', { name: 'إضافة عنصر' })
    await userEvent.type(within(form).getByLabelText('ابحث عن مكان'), 'قصر')
    await userEvent.selectOptions(within(form).getByLabelText('المكان'), await within(form).findByRole('option', { name: 'قصر العظم — دمشق' }))
    await userEvent.selectOptions(within(form).getByLabelText('اليوم'), '2')
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/plans/7/items')?.data).toEqual({
        item_type: 'place',
        day_no: 2,
        place_id: 5,
        start_time: '10:00',
        end_time: '11:00',
      }),
    )
  })

  it('adds a stay that ends on a later day', async () => {
    const requests = mockApi([...lookups, { url: '/plans/7', body: { data: plan } }, { method: 'POST', url: '/plans/7/items', body: { data: plan } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    const form = await screen.findByRole('form', { name: 'إضافة عنصر' })
    await userEvent.selectOptions(within(form).getByLabelText('النوع'), 'stay')
    await userEvent.selectOptions(within(form).getByLabelText('الخدمة'), await within(form).findByRole('option', { name: 'غرفة مزدوجة — فندق الياسمين' }))
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة' }))
    expect(await within(form).findByText('يجب أن يكون يوم المغادرة بعد يوم الوصول وضمن الرحلة.')).toBeInTheDocument()

    await userEvent.selectOptions(within(form).getByLabelText('يوم المغادرة'), '2')
    await userEvent.clear(within(form).getByLabelText('وقت الوصول'))
    await userEvent.type(within(form).getByLabelText('وقت الوصول'), '14:00')
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/plans/7/items')?.data).toMatchObject({ item_type: 'stay', day_no: 1, end_day_no: 2, service_id: 9 }),
    )
  })

  it('shows a server overlap error on the item form', async () => {
    mockApi([
      ...lookups,
      { url: '/plans/7', body: { data: plan } },
      { method: 'POST', url: '/plans/7/items', status: 422, body: { errors: { start_time: ['يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.'] } } },
    ])
    renderRoutes(routes, { path: '/plans/7', auth })

    const form = await screen.findByRole('form', { name: 'إضافة عنصر' })
    await userEvent.selectOptions(within(form).getByLabelText('النوع'), 'free_time')
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة' }))

    expect(await within(form).findByText('يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.')).toBeInTheDocument()
  })

  it('removes an item after confirmation', async () => {
    const requests = mockApi([...lookups, { url: '/plans/7', body: { data: plan } }, { method: 'DELETE', url: '/plan-items/1', body: { data: { ...plan, items: [] } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(within(await screen.findByRole('region', { name: 'اليوم 1' })).getByRole('button', { name: 'حذف' }))
    await acceptConfirm()

    await waitFor(() => expect(requests.some((request) => request.url === '/plan-items/1' && request.method === 'DELETE')).toBe(true))
  })
})

describe('medical and educational plans', () => {
  const medicalPlan: Plan = {
    ...plan,
    trip_type: 'medical',
    anchor_service_id: 4,
    treatment_day: 1,
    anchor_service: { id: 4, name: 'جلسات العلاج الفيزيائي', provider_name: 'مشفى الشام', pricing_unit: 'per_session', price: '20.00' },
    commitments: [
      { id: 11, title: 'جلسة علاج', kind: 'medical_appointment', source: 'service', service_id: 4, day_no: 1, date: '2027-01-02', start_time: '09:00', end_time: '10:00' },
      { id: 12, title: 'تحليل دم', kind: 'other', source: 'manual', service_id: null, day_no: 1, date: '2027-01-02', start_time: '12:00', end_time: '12:30' },
    ],
    cost: {
      ...plan.cost!,
      anchor_cost: 20,
      days: [
        {
          day_no: 1,
          date: '2027-01-02',
          legs: [
            { to_item_id: null, to_commitment_id: 11, distance_km: 3, duration_minutes: 8, cost: 0.9, approximate: false },
            { to_item_id: 1, to_commitment_id: null, distance_km: 2, duration_minutes: 6, cost: 0.6, approximate: false },
          ],
        },
        { day_no: 2, date: '2027-01-03', legs: [] },
      ],
      warnings: [{ code: 'commitment_conflict', commitment_id: 11, message: 'الموعد «جلسة علاج» في اليوم 1 (09:00–10:00) يتداخل مع: قلعة دمشق. انقل هذه العناصر إلى وقت آخر.' }],
    },
  }

  const medicalLookups = [
    ...lookups,
    { url: '/plans/7', body: { data: medicalPlan } },
    {
      url: '/plans/7/anchor-services',
      body: {
        data: [{ id: 4, name: 'جلسات العلاج الفيزيائي', provider_name: 'مشفى الشام', price: '20.00', pricing_unit: 'per_session' }],
        meta: { current_page: 1, last_page: 1, per_page: 20, total: 1 },
      },
    },
  ]

  it('shows the anchor, its commitments in time order with their legs, and the clash warning', async () => {
    mockApi(medicalLookups)
    renderRoutes(routes, { path: '/plans/7', auth })

    const anchor = await screen.findByRole('region', { name: 'الخدمة الأساسية' })
    expect(within(anchor).getByText('جلسات العلاج الفيزيائي — مشفى الشام')).toBeInTheDocument()
    expect(screen.getByText('منها الخدمة الأساسية: 20 $')).toBeInTheDocument()
    expect(screen.getByText(/يتداخل مع: قلعة دمشق/)).toBeInTheDocument()

    const dayOne = screen.getByRole('region', { name: 'اليوم 1' })
    const names = within(dayOne)
      .getAllByText(/^(جلسة علاج|قلعة دمشق|تحليل دم)$/)
      .map((element) => element.textContent)
    expect(names).toEqual(['جلسة علاج', 'قلعة دمشق', 'تحليل دم'])
    expect(within(dayOne).getByText('من جدول الخدمة')).toBeInTheDocument()
    expect(within(dayOne).getByText('يدوي')).toBeInTheDocument()
    expect(within(dayOne).getByText(/3 كم، نحو 8 دقيقة/)).toBeInTheDocument()
    expect(within(dayOne).getAllByRole('button', { name: 'تعديل الموعد' })).toHaveLength(1)
  })

  it('books the chosen entity for its own plan', async () => {
    const requests = mockApi([
      ...medicalLookups.slice(0, -2),
      { url: '/plans/7', body: { data: { ...medicalPlan, anchor_service: { ...medicalPlan.anchor_service!, bookable: true } } } },
      { method: 'POST', url: '/bookings', status: 202, body: { data: { id: 5 } } },
    ])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'احجز الخدمة الأساسية' }))
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST' && request.url === '/bookings')).toBe(true))
    expect(requests.find((request) => request.method === 'POST' && request.url === '/bookings')?.data).toMatchObject({
      service_id: 4,
      plan_id: 7,
      plan_item_id: null,
      start_date: '2027-01-02',
      end_date: '2027-01-02',
    })
  })

  it('asks only for the chosen entity first, then offers tourist places as an optional step', async () => {
    mockApi([
      ...lookups,
      { url: '/plans/7', body: { data: { ...medicalPlan, anchor_service_id: null, treatment_day: null, anchor_service: null, commitments: [], items: [] } } },
      { url: '/plans/7/anchor-services', body: { data: [{ id: 4, name: 'جلسات العلاج الفيزيائي', provider_name: 'مشفى الشام', price: '20.00', pricing_unit: 'per_session' }] } },
      { method: 'PUT', url: '/plans/7/anchor', body: { data: { ...medicalPlan, items: [] } } },
    ])
    renderRoutes(routes, { path: '/plans/7', auth })

    expect(await screen.findByRole('heading', { name: 'الخطوة 1 من 2: الخدمة الأساسية' })).toBeInTheDocument()
    expect(screen.queryByRole('form', { name: 'إضافة عنصر' })).not.toBeInTheDocument()
    expect(screen.queryByRole('form', { name: 'إضافة موعد' })).not.toBeInTheDocument()

    const anchor = screen.getByRole('region', { name: 'الخدمة الأساسية' })
    await userEvent.selectOptions(within(anchor).getByLabelText('الخدمة الأساسية'), await within(anchor).findByRole('option', { name: 'جلسات العلاج الفيزيائي — مشفى الشام' }))
    expect(within(anchor).getByRole('button', { name: 'اختيار' })).toBeDisabled()
    await userEvent.selectOptions(within(anchor).getByLabelText('يوم بدء العلاج'), 'اليوم 1')
    await userEvent.click(within(anchor).getByRole('button', { name: 'اختيار' }))

    const step = await screen.findByRole('region', { name: 'الخطوة 2 من 2' })
    expect(within(step).getByRole('link', { name: 'إنهاء' })).toHaveAttribute('href', '/plans')
    expect(screen.queryByRole('form', { name: 'إضافة عنصر' })).not.toBeInTheDocument()

    await userEvent.click(within(step).getByRole('button', { name: 'إضافة أماكن سياحية' }))
    expect(screen.getByRole('form', { name: 'إضافة عنصر' })).toBeInTheDocument()
  })

  describe('booking another service first', () => {
    const hotel: PlanItem = { ...plan.items![0], item_type: 'service', place: null, service: { id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق الياسمين', pricing_unit: 'per_night', price: '40.00', bookable: true } }

    function openPlan(changes: Partial<Plan>, anchorBookable = true) {
      mockApi([...lookups, { url: '/plans/7', body: { data: { ...medicalPlan, items: [hotel], anchor_service: { ...medicalPlan.anchor_service!, bookable: anchorBookable }, ...changes } } }])
      return renderRoutes(routes, { path: '/plans/7', auth })
    }

    const bookHotel = async () => userEvent.click(within(await screen.findByRole('region', { name: 'اليوم 1' })).getByRole('button', { name: 'احجز' }))

    it('advises booking the chosen entity first and lets the tourist go on', async () => {
      openPlan({ has_booked_service: false })
      await bookHotel()

      expect(screen.getByText(/ننصحك بحجز الخدمة الأساسية «جلسات العلاج الفيزيائي» وانتظار تأكيدها/)).toBeInTheDocument()
      expect(screen.queryByRole('form', { name: 'طلب حجز' })).not.toBeInTheDocument()

      await userEvent.click(screen.getByRole('button', { name: 'متابعة' }))
      expect(screen.getByRole('form', { name: 'طلب حجز' })).toBeInTheDocument()
    })

    it('points to the provider when the chosen entity is not booked through the platform', async () => {
      openPlan({ has_booked_service: false }, false)
      await bookHotel()

      expect(screen.getByText(/لا تُحجز عبر المنصة. ننصحك بحجزها لدى المزوّد مباشرة/)).toBeInTheDocument()
    })

    it('says nothing once a service of the plan is booked', async () => {
      openPlan({ has_booked_service: true })
      await bookHotel()

      expect(screen.getByRole('form', { name: 'طلب حجز' })).toBeInTheDocument()
    })

    it('stays quiet for the plan after the tourist asks not to be reminded', async () => {
      const { unmount } = openPlan({ has_booked_service: false })
      await bookHotel()
      await userEvent.click(screen.getByLabelText('لا تذكّرني مجدداً في هذه الخطة'))
      await userEvent.click(screen.getByRole('button', { name: 'متابعة' }))
      unmount()

      openPlan({ has_booked_service: false })
      await bookHotel()
      expect(screen.getByRole('form', { name: 'طلب حجز' })).toBeInTheDocument()
    })
  })

  it('chooses an anchor service found by search', async () => {
    const requests = mockApi([...medicalLookups, { method: 'PUT', url: '/plans/7/anchor', body: { data: medicalPlan } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    const anchor = await screen.findByRole('region', { name: 'الخدمة الأساسية' })
    await userEvent.selectOptions(
      within(anchor).getByLabelText('الخدمة الأساسية'),
      await within(anchor).findByRole('option', { name: 'جلسات العلاج الفيزيائي — مشفى الشام' }),
    )
    await userEvent.click(within(anchor).getByRole('button', { name: 'تغيير' }))

    await waitFor(() => expect(requests.find((request) => request.url === '/plans/7/anchor')?.data).toEqual({ service_id: 4, treatment_day: 1 }))
  })

  it('moves the treatment to another day and shows why a day is refused', async () => {
    const message = 'لا موعد متاحاً في هذا اليوم. الأيام المتاحة ضمن رحلتك: 1.'
    const requests = mockApi([...medicalLookups, { method: 'PUT', url: '/plans/7/anchor', status: 422, body: { errors: { treatment_day: [message] } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    const anchor = await screen.findByRole('region', { name: 'الخدمة الأساسية' })
    expect(within(anchor).getByText('يبدأ العلاج في اليوم 1')).toBeInTheDocument()
    await userEvent.selectOptions(within(anchor).getByLabelText('يوم بدء العلاج'), 'اليوم 2')
    await userEvent.click(within(anchor).getByRole('button', { name: 'تغيير' }))

    expect(await within(anchor).findByText(message)).toBeInTheDocument()
    expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ service_id: 4, treatment_day: 2 })
  })

  it('shows the activity allowed during the treatment and books its days within the trip', async () => {
    const treated: Plan = {
      ...medicalPlan,
      anchor_service: {
        ...medicalPlan.anchor_service!,
        bookable: true,
        treatment_phases: [
          { days: 1, max_activity: null },
          { days: 3, max_activity: 'calm' },
        ],
      },
    }
    const requests = mockApi([...medicalLookups.slice(0, -2), { url: '/plans/7', body: { data: treated } }, { method: 'POST', url: '/bookings', status: 202, body: { data: { id: 5 } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    const phases = within(await screen.findByRole('list', { name: 'مراحل العلاج' })).getAllByRole('listitem')
    expect(phases.map((phase) => phase.textContent)).toEqual(['يوم العلاج 1: ولا نشاط (راحة تامة)', 'أيام العلاج 2–4: نشاط هادئ على الأكثر'])

    await userEvent.click(screen.getByRole('button', { name: 'احجز الخدمة الأساسية' }))
    await userEvent.click(screen.getByRole('button', { name: 'إرسال طلب الحجز' }))
    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ start_date: '2027-01-02', end_date: '2027-01-03' })
  })

  it('asks for no treatment day in an educational plan', async () => {
    mockApi([...medicalLookups.filter((lookup) => lookup.url !== '/plans/7'), { url: '/plans/7', body: { data: { ...medicalPlan, trip_type: 'educational', treatment_day: null } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    expect(within(await screen.findByRole('region', { name: 'الخدمة الأساسية' })).queryByLabelText('يوم بدء العلاج')).not.toBeInTheDocument()
  })

  it('removes the anchor after confirmation', async () => {
    const requests = mockApi([...medicalLookups, { method: 'DELETE', url: '/plans/7/anchor', body: { data: { ...medicalPlan, anchor_service_id: null, anchor_service: null, commitments: [] } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(within(await screen.findByRole('region', { name: 'الخدمة الأساسية' })).getByRole('button', { name: 'إزالة' }))
    await acceptConfirm()

    await waitFor(() => expect(requests.some((request) => request.url === '/plans/7/anchor' && request.method === 'DELETE')).toBe(true))
    expect(await screen.findByText(/لم تُختر خدمة أساسية بعد/)).toBeInTheDocument()
  })

  it('adds a manual commitment and shows a server overlap error', async () => {
    const requests = mockApi([
      ...medicalLookups,
      { method: 'POST', url: '/plans/7/commitments', status: 422, body: { errors: { start_time: ['يتداخل هذا الوقت مع الموعد «جلسة علاج» (09:00–10:00).'] } } },
    ])
    renderRoutes(routes, { path: '/plans/7', auth })

    const form = await screen.findByRole('form', { name: 'إضافة موعد' })
    await userEvent.type(within(form).getByLabelText('عنوان الموعد'), 'مراجعة الطبيب')
    await userEvent.selectOptions(within(form).getByLabelText('يوم الموعد'), '2')
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة الموعد' }))

    expect(await within(form).findByText('يتداخل هذا الوقت مع الموعد «جلسة علاج» (09:00–10:00).')).toBeInTheDocument()
    expect(requests.find((request) => request.url === '/plans/7/commitments')?.data).toEqual({
      title: 'مراجعة الطبيب',
      kind: 'medical_appointment',
      day_no: 2,
      start_time: '09:00',
      end_time: '10:00',
    })
  })

  it('checks the commitment times before sending', async () => {
    const requests = mockApi(medicalLookups)
    renderRoutes(routes, { path: '/plans/7', auth })

    const form = await screen.findByRole('form', { name: 'إضافة موعد' })
    await userEvent.type(within(form).getByLabelText('عنوان الموعد'), 'مراجعة')
    await userEvent.clear(within(form).getByLabelText('ينتهي'))
    await userEvent.type(within(form).getByLabelText('ينتهي'), '08:00')
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة الموعد' }))

    expect(await within(form).findByText('يجب أن يكون وقت النهاية بعد وقت البداية.')).toBeInTheDocument()
    expect(requests.some((request) => request.url === '/plans/7/commitments')).toBe(false)
  })

  it('edits a manual commitment and deletes it after confirmation', async () => {
    const requests = mockApi([
      ...medicalLookups,
      { method: 'PUT', url: '/plan-commitments/12', body: { data: medicalPlan } },
      { method: 'DELETE', url: '/plan-commitments/12', body: { data: medicalPlan } },
    ])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(within(await screen.findByRole('region', { name: 'اليوم 1' })).getByRole('button', { name: 'تعديل الموعد' }))
    const form = screen.getByRole('form', { name: 'تعديل موعد' })
    expect(within(form).getByLabelText('عنوان الموعد')).toHaveValue('تحليل دم')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ الموعد' }))
    await waitFor(() =>
      expect(requests.find((request) => request.url === '/plan-commitments/12' && request.method === 'PUT')?.data).toMatchObject({ title: 'تحليل دم', kind: 'other', start_time: '12:00' }),
    )

    await userEvent.click(within(screen.getByRole('region', { name: 'اليوم 1' })).getByRole('button', { name: 'حذف الموعد' }))
    await acceptConfirm()
    await waitFor(() => expect(requests.some((request) => request.url === '/plan-commitments/12' && request.method === 'DELETE')).toBe(true))
  })
})
