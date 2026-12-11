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

function mockList(extra: Parameters<typeof mockApi>[0] = []) {
  return mockApi([
    { url: '/places', body: { data: [citadel], meta } },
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
    expect(card).toHaveTextContent('★ 4.40 (5)')
  })

  it('says a place has no ratings instead of showing zero stars', async () => {
    mockApi([
      { url: '/places', body: { data: [{ ...citadel, avg_rating: null, ratings_count: 0 }], meta } },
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

  it('searches near the user only after they ask', async () => {
    const getCurrentPosition = vi.fn((success: PositionCallback) =>
      success({ coords: { latitude: 33.511, longitude: 36.306 } } as GeolocationPosition),
    )
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition } })
    const requests = mockList()
    renderRoutes(routes, { path: '/places' })
    await screen.findByRole('link', { name: 'قلعة دمشق' })

    expect(getCurrentPosition).not.toHaveBeenCalled()
    await userEvent.click(screen.getByRole('button', { name: 'الأماكن القريبة مني' }))

    await waitFor(() =>
      expect(requests.filter((request) => request.url === '/places').at(-1)?.params).toMatchObject({ near: '33.511,36.306', radius_km: 25 }),
    )
    expect(screen.getByText('الأماكن ضمن 25 كم من موقعك، الأقرب أولاً.')).toBeInTheDocument()
  })

  it('explains when the location cannot be read', async () => {
    vi.stubGlobal('navigator', { ...navigator, geolocation: { getCurrentPosition: (_: unknown, fail: () => void) => fail() } })
    mockList()
    renderRoutes(routes, { path: '/places' })

    await userEvent.click(await screen.findByRole('button', { name: 'الأماكن القريبة مني' }))

    expect(screen.getByText(/تعذّر تحديد موقعك/)).toBeInTheDocument()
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
    expect(within(section).getByText('★ 4.40 (5)')).toBeInTheDocument()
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
