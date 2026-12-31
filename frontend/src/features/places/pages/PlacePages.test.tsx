import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { mockApi, renderRoutes } from '../../../test/render'
import type { Place } from '../types'
import { PlaceDetailPage } from './PlaceDetailPage'
import { PlacesPage } from './PlacesPage'

const routes: RouteObject[] = [
  { path: '/places', element: <PlacesPage /> },
  { path: '/places/:placeId', element: <PlaceDetailPage /> },
]

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

const citadel: Place = {
  id: 3,
  name: 'قلعة دمشق',
  description: 'قلعة أيوبية في الزاوية الشمالية الغربية من سور المدينة القديمة.',
  governorate_id: 1,
  governorate_name: 'دمشق',
  latitude: '33.5116670',
  longitude: '36.3019440',
  is_always_open: false,
  estimated_duration_minutes: 75,
  entry_price: '3.00',
  activity_level: 'active',
  is_outdoor: true,
  avg_rating: '4.40',
  ratings_count: 5,
  is_active: true,
  main_image_url: 'http://localhost:8000/uploads/places/damascus-citadel/1.jpg',
  interests: [{ id: 2, short_name: 'تاريخ' }],
  working_hours: [{ day_of_week: 0, opens_at: '09:00', closes_at: '17:00' }],
  images: [
    {
      id: 10,
      url: 'http://localhost:8000/uploads/places/damascus-citadel/1.jpg',
      author: 'Bernard Gagnon',
      license: 'CC BY-SA 3.0',
      license_url: 'https://creativecommons.org/licenses/by-sa/3.0',
      source_url: 'https://commons.wikimedia.org/wiki/File:Citadel.jpg',
      sort_order: 0,
    },
    { id: 11, url: 'http://x/2.jpg', author: 'Smart Journey team', license: 'CC BY 4.0', license_url: null, source_url: null, sort_order: 1 },
  ],
}

const hotel = { id: 7, business_name: 'فندق الياسمين', description: '', main_image_url: null, category_name: 'فندق', governorate_name: 'حلب', avg_rating: '4.90', ratings_count: 2, services_count: 3 }

const categories = [
  { id: 4, name: 'مطاعم', offers_group_trips: false, trip_types: [{ trip_type: 'tourism', is_anchor: false }], sub_categories: [{ id: 7, category_id: 4, name: 'مأكولات بحرية' }] },
  { id: 5, name: 'مشافٍ', offers_group_trips: false, trip_types: [{ trip_type: 'medical', is_anchor: true }], sub_categories: [] },
]

function mockList(extra: Parameters<typeof mockApi>[0] = []) {
  return mockApi([
    { url: '/places', body: { data: [citadel], meta } },
    { url: '/providers', body: { data: [hotel], meta: { ...meta, last_page: 2 } } },
    { url: '/categories', body: { data: categories } },
    { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }] } },
    { url: '/interests', body: { data: [{ id: 2, short_name: 'تاريخ', question_text: '؟', is_active: true }] } },
    ...extra,
  ])
}

afterEach(() => {
  vi.unstubAllGlobals()
})

describe('places list', () => {
  it('shows place cards with price, duration and rating', async () => {
    mockList()
    renderRoutes(routes, { path: '/places' })

    const card = (await screen.findByRole('link', { name: 'قلعة دمشق' })).closest('div')!
    expect(card).toHaveTextContent('الدخول 3 $')
    expect(card).toHaveTextContent('ساعة و15 دقيقة')
    expect(card).toHaveTextContent('★ 4.4 (5 تقييمات)')
    expect(within(card).getByText('نشاط حركي')).toBeInTheDocument()
  })

  it('says a place has no ratings instead of showing zero stars', async () => {
    mockApi([
      { url: '/places', body: { data: [{ ...citadel, avg_rating: null, ratings_count: 0 }], meta } },
      { url: '/providers', body: { data: [], meta } },
      { url: '/categories', body: { data: [] } },
      { url: '/governorates', body: { data: [] } },
      { url: '/interests', body: { data: [] } },
    ])
    renderRoutes(routes, { path: '/places' })

    const card = (await screen.findByRole('link', { name: 'قلعة دمشق' })).closest('div')!
    expect(card).toHaveTextContent('لا توجد تقييمات')
    expect(card).not.toHaveTextContent('★')
  })

  it('sends the chosen filters', async () => {
    const requests = mockList()
    renderRoutes(routes, { path: '/places' })
    await screen.findByRole('link', { name: 'قلعة دمشق' })

    await userEvent.selectOptions(screen.getByLabelText('المحافظة'), '1')
    await userEvent.selectOptions(await screen.findByLabelText('الاهتمام'), '2')
    await userEvent.click(screen.getByLabelText('دخول مجاني فقط'))
    await userEvent.type(screen.getByLabelText('بحث'), 'قلعة')
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))

    await waitFor(() =>
      expect(requests.filter((request) => request.url === '/places').at(-1)?.params).toMatchObject({
        page: 1,
        governorate_id: '1',
        interest_id: '2',
        search: 'قلعة',
        free: 1,
      }),
    )
  })

  it('shows a place then a provider, and pages through both', async () => {
    const requests = mockList()
    renderRoutes(routes, { path: '/places' })

    expect(await screen.findByRole('link', { name: 'فندق الياسمين' })).toHaveAttribute('href', '/providers/7')
    expect(screen.getAllByRole('heading', { level: 2 }).map((heading) => heading.textContent).slice(0, 2)).toEqual(['قلعة دمشق', 'فندق الياسمين'])
    expect(screen.getByText('فندق · حلب')).toBeInTheDocument()
    expect(screen.getByText('عدد الخدمات: 3')).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'التالي' }))
    await waitFor(() => expect(requests.filter((request) => request.url === '/providers').at(-1)?.params).toMatchObject({ page: 2 }))
  })

  it('starts with tourism only, and the visitor adds the other trip types', async () => {
    const requests = mockList()
    renderRoutes(routes, { path: '/places' })
    await screen.findByRole('link', { name: 'فندق الياسمين' })
    const lastProviders = () => requests.filter((request) => request.url === '/providers').at(-1)?.params

    expect(lastProviders()).toMatchObject({ trip_types: ['tourism'] })
    expect(screen.queryByRole('option', { name: 'مشافٍ' })).not.toBeInTheDocument()

    await userEvent.click(screen.getByLabelText('علاجية'))
    expect(screen.getByRole('option', { name: 'مشافٍ' })).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(lastProviders()).toMatchObject({ trip_types: ['tourism', 'medical'] }))

    await userEvent.click(screen.getByLabelText('سياحية'))
    expect(screen.getByLabelText('أماكن')).toBeDisabled()
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(lastProviders()).toMatchObject({ trip_types: ['medical'] }))
    expect(screen.queryByRole('link', { name: 'قلعة دمشق' })).not.toBeInTheDocument()
  })

  it('shows only the ticked kind', async () => {
    mockList()
    renderRoutes(routes, { path: '/places' })
    await screen.findByRole('link', { name: 'فندق الياسمين' })

    await userEvent.click(screen.getByLabelText('خدمات'))
    expect(screen.queryByLabelText('تصنيف الخدمات')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))

    await waitFor(() => expect(screen.queryByRole('link', { name: 'فندق الياسمين' })).not.toBeInTheDocument())
    expect(screen.getByRole('link', { name: 'قلعة دمشق' })).toBeInTheDocument()
  })

  it('offers the sub-categories of the chosen category, and forgets the choice when the category changes', async () => {
    const requests = mockList()
    renderRoutes(routes, { path: '/places' })
    await screen.findByRole('link', { name: 'فندق الياسمين' })
    const lastParams = () => requests.filter((request) => request.url === '/providers').at(-1)?.params

    expect(screen.queryByLabelText('التصنيف الفرعي')).not.toBeInTheDocument()
    await userEvent.selectOptions(screen.getByLabelText('تصنيف الخدمات'), '4')
    await userEvent.selectOptions(screen.getByLabelText('التصنيف الفرعي'), 'مأكولات بحرية')
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(lastParams()).toMatchObject({ category_id: '4', sub_category_id: '7' }))

    await userEvent.selectOptions(screen.getByLabelText('تصنيف الخدمات'), '')
    expect(screen.queryByLabelText('التصنيف الفرعي')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(lastParams()).toMatchObject({ category_id: undefined, sub_category_id: undefined }))
  })

  it('filters both kinds by governorate, and leaves one kind for a category or a place filter', async () => {
    const requests = mockList()
    renderRoutes(routes, { path: '/places' })
    await screen.findByRole('link', { name: 'قلعة دمشق' })

    await userEvent.selectOptions(screen.getByLabelText('المحافظة'), '1')
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(requests.filter((request) => request.url === '/providers').at(-1)?.params).toMatchObject({ governorate_id: '1' }))
    expect(requests.filter((request) => request.url === '/places').at(-1)?.params).toMatchObject({ governorate_id: '1' })

    await userEvent.selectOptions(screen.getByLabelText('تصنيف الخدمات'), '4')
    expect(screen.getByLabelText('المحافظة')).toHaveValue('1')
    expect(screen.queryByLabelText('المكان')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    await waitFor(() => expect(requests.filter((request) => request.url === '/providers').at(-1)?.params).toMatchObject({ category_id: '4', governorate_id: '1' }))
    expect(screen.queryByRole('link', { name: 'قلعة دمشق' })).not.toBeInTheDocument()

    await userEvent.selectOptions(screen.getByLabelText('تصنيف الخدمات'), '')
    await userEvent.selectOptions(screen.getByLabelText('المكان'), '1')
    expect(screen.queryByLabelText('تصنيف الخدمات')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'بحث' }))
    expect(await screen.findByRole('link', { name: 'قلعة دمشق' })).toBeInTheDocument()
    expect(screen.queryByRole('link', { name: 'فندق الياسمين' })).not.toBeInTheDocument()
  })
})

describe('place details', () => {
  it('links to the map instead of showing coordinates', async () => {
    mockApi([{ url: '/places/3', body: { data: citadel } }])
    renderRoutes(routes, { path: '/places/3' })

    expect(await screen.findByRole('link', { name: 'عرض على الخريطة' })).toHaveAttribute('href', '/map?place=3')
    expect(screen.queryByText(/33\.51/)).not.toBeInTheDocument()
    expect(screen.queryByText(/36\.30/)).not.toBeInTheDocument()
  })

  it('shows hours, interests and every photo with its credit', async () => {
    mockApi([{ url: '/places/3', body: { data: citadel } }])
    renderRoutes(routes, { path: '/places/3' })

    expect(await screen.findByRole('heading', { name: 'قلعة دمشق' })).toBeInTheDocument()
    expect(screen.getByText('تاريخ')).toBeInTheDocument()

    const hours = screen.getByRole('list', { name: 'ساعات الزيارة' })
    expect(within(hours).getByText('السبت: 09:00 – 17:00')).toBeInTheDocument()
    expect(within(hours).getByText('الأحد: مغلق')).toBeInTheDocument()

    const gallery = screen.getByRole('list', { name: 'صور قلعة دمشق' })
    expect(within(gallery).getByRole('link', { name: 'Bernard Gagnon' })).toHaveAttribute('href', citadel.images![0].source_url)
    expect(within(gallery).getByRole('link', { name: 'CC BY-SA 3.0' })).toBeInTheDocument()
    expect(within(gallery).getByText(/Smart Journey team/)).toBeInTheDocument()
  })

  it('puts the main photo first', async () => {
    mockApi([{ url: '/places/3', body: { data: { ...citadel, main_image_url: 'http://x/2.jpg' } } }])
    renderRoutes(routes, { path: '/places/3' })

    const gallery = await screen.findByRole('list', { name: 'صور قلعة دمشق' })
    expect(within(gallery).getAllByRole('img').map((image) => image.getAttribute('src'))).toEqual(['http://x/2.jpg', citadel.images![0].url])
  })

  it('shows the place ratings', async () => {
    mockApi([
      { url: '/places/3', body: { data: citadel } },
      {
        url: '/places/3/ratings',
        body: {
          data: [{ id: 1, stars: 4, comment: 'إطلالة جميلة', comment_hidden: false, author_first_name: 'مروان', created_at: '2026-11-20T10:00:00Z', updated_at: '2026-11-20T10:00:00Z' }],
          meta: { ...meta, total: 1 },
        },
      },
    ])
    renderRoutes(routes, { path: '/places/3' })

    const section = await screen.findByRole('region', { name: 'التقييمات' })
    expect(section).toHaveTextContent('★ 4.4 (5 تقييمات)')
    expect(await within(section).findByText('إطلالة جميلة')).toBeInTheDocument()
  })

  it('says when a place is always open', async () => {
    mockApi([{ url: '/places/3', body: { data: { ...citadel, is_always_open: true, working_hours: [] } } }])
    renderRoutes(routes, { path: '/places/3' })

    expect(await screen.findByText('مفتوح دائماً.')).toBeInTheDocument()
  })

  it('shows the not-found message for an unknown place', async () => {
    mockApi([{ url: '/places/99', status: 404, body: { message: 'Not Found' } }])
    renderRoutes(routes, { path: '/places/99' })

    expect(await screen.findByRole('alert')).toHaveTextContent('العنصر المطلوب غير موجود.')
  })
})
