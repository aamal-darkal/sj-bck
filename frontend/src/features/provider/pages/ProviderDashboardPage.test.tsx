import { screen, within } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { ProviderBookingSummary } from '../../provider-bookings/types'
import type { ServiceTemplate } from '../../templates/types'
import { ProviderDashboardPage } from './ProviderDashboardPage'

const routes = [{ path: '/provider', element: <ProviderDashboardPage /> }]

const auth = makeAuth({
  user: makeUser({
    role: 'provider',
    provider: {
      id: 5,
      main_category_id: 1,
      business_name: 'فندق الياسمين',
      description: '',
      account_status: 'approved',
      review_note: null,
    },
  }),
})

const room: ServiceTemplate = {
  id: 1,
  category_id: 1,
  sub_category_id: null,
  sub_category_name: null,
  name: 'غرفة فندقية',
  description: 'تُحجز بالليلة.',
  requires_location: true,
  fields: [
    {
      id: 10,
      field_key: 'room_type',
      label: 'نوع الغرفة',
      description: null,
      data_type: 'select',
      is_required: true,
      options: ['مفردة', 'مزدوجة'],
      sort_order: 0,
    },
    {
      id: 11,
      field_key: 'amenities',
      label: 'المرافق',
      description: null,
      data_type: 'text',
      is_required: false,
      options: null,
      sort_order: 1,
    },
  ],
}

const summary: ProviderBookingSummary = {
  total: 12,
  by_status: { sending: 0, pending: 3, confirmed: 6, rejected: 1, cancel_requested: 0, cancelled: 2, failed: 0 },
  upcoming_confirmed: 4,
  last_30_days: 5,
  by_day: [{ date: '2027-01-01', count: 0 }, { date: '2027-01-02', count: 5 }],
}

const ratings = {
  url: '/provider/ratings/summary',
  body: {
    data: [
      { service_id: 1, service_name: 'غرفة', avg_rating: '4.50', ratings_count: 2, stars_distribution: [{ stars: 5, count: 1 }, { stars: 4, count: 1 }] },
      { service_id: 2, service_name: 'جناح', avg_rating: '3.00', ratings_count: 1, stars_distribution: [{ stars: 3, count: 1 }] },
    ],
  },
}
const latest = {
  url: '/provider/bookings',
  body: {
    data: [1, 2, 3, 4, 5, 6].map((id) => ({
      id,
      status: 'pending',
      service: { id: 1, name: `خدمة ${id}` },
      customer: { name: 'سارة' },
      start_date: '2027-01-02',
      end_date: '2027-01-03',
      external_reference: null,
    })),
    meta: {},
  },
}

describe('provider dashboard', () => {
  it('shows the booking counts of the provider with links to the filtered list', async () => {
    mockApi([
      ratings,
      latest,
      { url: '/provider/bookings/summary', body: { data: summary } },
      { url: '/provider/service-templates', body: { data: [] } },
    ])
    renderRoutes(routes, { path: '/provider', auth })

    const card = async (name: string) => (await screen.findByRole('link', { name })).closest('li')
    expect(await card('بانتظار التأكيد')).toHaveTextContent('3')
    expect(await card('مؤكّدة قادمة')).toHaveTextContent('4')
    expect(screen.getByRole('link', { name: 'مؤكّدة قادمة' })).toHaveAttribute('href', '/provider/bookings?status=confirmed')
    expect(screen.getByText('حجوزات آخر 30 يومًا').closest('li')).toHaveTextContent('5')

    const chart = within(screen.getByRole('region', { name: 'الحجوزات خلال 30 يومًا' }))
    expect(chart.getAllByRole('row')).toHaveLength(1)
    expect(chart.getByRole('cell', { name: '5' })).toBeInTheDocument()

    const byStatus = within(screen.getByRole('region', { name: 'الحجوزات حسب الحالة (12)' }))
    expect(byStatus.getByRole('link', { name: 'بانتظار تأكيد المزوّد' })).toHaveAttribute('href', '/provider/bookings?status=pending')
    expect(screen.getByText(/محسوب بالتوقيت العالمي/)).toBeInTheDocument()
  })

  it('shows the average of all ratings and the five newest bookings', async () => {
    mockApi([
      ratings,
      latest,
      { url: '/provider/bookings/summary', body: { data: summary } },
      { url: '/provider/service-templates', body: { data: [] } },
    ])
    renderRoutes(routes, { path: '/provider', auth })

    expect(await screen.findByRole('region', { name: 'توزيع التقييمات (3)' })).toBeInTheDocument()
    expect((await screen.findByRole('link', { name: 'متوسط التقييم' })).closest('li')).toHaveTextContent('4.0')
    expect(await screen.findByRole('link', { name: 'خدمة 5' })).toHaveAttribute('href', '/provider/bookings/5')
    expect(screen.queryByRole('link', { name: 'خدمة 6' })).not.toBeInTheDocument()
  })

  it('keeps the templates when the counts cannot be loaded', async () => {
    mockApi([
      ratings,
      latest,
      { url: '/provider/bookings/summary', status: 500, body: { message: 'خطأ' } },
      { url: '/provider/service-templates', body: { data: [room] } },
    ])
    renderRoutes(routes, { path: '/provider', auth })

    expect(await screen.findByRole('alert')).toBeInTheDocument()
    expect(await screen.findByRole('list', { name: 'حقول غرفة فندقية' })).toBeInTheDocument()
  })

  it('shows the available templates with their fields', async () => {
    mockApi([
      ratings,
      latest,
      { url: '/provider/bookings/summary', body: { data: summary } },
      { url: '/provider/service-templates', body: { data: [room, { ...room, id: 2, name: 'جناح تراثي', sub_category_name: 'فندق تراثي', fields: [] }] } },
    ])
    renderRoutes(routes, { path: '/provider', auth })

    expect(screen.getByRole('heading', { name: 'أهلاً، فندق الياسمين' })).toBeInTheDocument()
    const fields = await screen.findByRole('list', { name: 'حقول غرفة فندقية' })
    const roomType = within(fields).getByText('نوع الغرفة').closest('li')!

    expect(within(roomType).getByText('إلزامي')).toBeInTheDocument()
    expect(within(roomType).getByText(/مفردة، مزدوجة/)).toBeInTheDocument()
    expect(within(within(fields).getByText('المرافق').closest('li')!).queryByText('إلزامي')).not.toBeInTheDocument()
    expect(screen.getByText('فندق تراثي')).toBeInTheDocument()
  })

  it('says when there are no templates for the category', async () => {
    mockApi([
      ratings,
      latest,
      { url: '/provider/bookings/summary', body: { data: summary } },
      { url: '/provider/service-templates', body: { data: [] } },
    ])
    renderRoutes(routes, { path: '/provider', auth })

    expect(await screen.findByText('لا توجد قوالب خدمات لتصنيفك بعد.')).toBeInTheDocument()
  })
})
