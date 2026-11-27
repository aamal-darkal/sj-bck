import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { Plan } from '../types'
import { NewPlanPage, PlanPage, PlansPage } from './PlanPages'

const routes: RouteObject[] = [
  { path: '/plans', element: <PlansPage /> },
  { path: '/plans/new', element: <NewPlanPage /> },
  { path: '/plans/:planId', element: <PlanPage /> },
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
    transport_km: 6,
    transport_cost: 1.8,
    cost_min: 13.62,
    cost_max: 13.98,
    budget: '50.00',
    days: [
      {
        day_no: 1,
        date: '2027-01-02',
        legs: [
          { to_item_id: 1, distance_km: 2, duration_minutes: 6, cost: 0.6, approximate: false },
          { to_item_id: null, distance_km: 2.4, duration_minutes: 3, cost: 0.72, approximate: true },
        ],
      },
      { day_no: 2, date: '2027-01-03', legs: [] },
    ],
    warnings: [{ code: 'approximate_distance', message: 'بعض المسافات تقريبية لتعذر الوصول إلى خدمة الطرق.' }],
  },
}

const lookups = [
  { url: '/transport-modes', body: { data: [{ id: 2, name: 'تكسي', price_per_km: '0.30' }] } },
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

  it('checks travellers and the start point before sending', async () => {
    const requests = mockApi(lookups)
    renderRoutes(routes, { path: '/plans/new', auth })

    await userEvent.type(screen.getByLabelText('عنوان الخطة'), 'رحلة')
    await userEvent.type(screen.getByLabelText('تاريخ البداية'), '2027-01-02')
    await userEvent.clear(screen.getByLabelText('عدد المسافرين'))
    await userEvent.type(screen.getByLabelText('عدد المسافرين'), '60')
    await userEvent.type(screen.getByLabelText('خط العرض'), '30')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الخطة' }))

    expect(await screen.findByText('عدد المسافرين من 1 إلى 50.')).toBeInTheDocument()
    expect(screen.getByText('يجب أن يكون الموقع داخل سوريا: خط العرض بين 32 و37.5.')).toBeInTheDocument()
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
    vi.spyOn(window, 'confirm').mockReturnValue(true)
    const requests = mockApi([...lookups, { url: '/plans/7', body: { data: plan } }, { method: 'DELETE', url: '/plan-items/1', body: { data: { ...plan, items: [] } } }])
    renderRoutes(routes, { path: '/plans/7', auth })

    await userEvent.click(within(await screen.findByRole('region', { name: 'اليوم 1' })).getByRole('button', { name: 'حذف' }))

    await waitFor(() => expect(requests.some((request) => request.url === '/plan-items/1' && request.method === 'DELETE')).toBe(true))
  })
})
