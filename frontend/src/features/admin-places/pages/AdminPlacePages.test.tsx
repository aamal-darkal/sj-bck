import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { acceptConfirm, makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { MapViewProps } from '../../map/components/MapView'
import type { Place } from '../../places/types'
import { AdminPlacesPage, EditPlacePage, NewPlacePage } from './AdminPlacePages'

vi.mock('../../map/components/MapView', () => ({
  MapView: (props: MapViewProps) => (
    <div role="region" aria-label={props.label} data-focus={JSON.stringify(props.focus ?? null)}>
      <button type="button" onClick={() => props.onMapClick?.({ latitude: 33.5102, longitude: 36.3069 })}>
        نقر داخل سوريا
      </button>
      <button type="button" onClick={() => props.onMapClick?.({ latitude: 30.0444, longitude: 31.2357 })}>
        نقر خارج سوريا
      </button>
    </div>
  ),
}))

const routes: RouteObject[] = [
  { path: '/admin/places', element: <AdminPlacesPage /> },
  { path: '/admin/places/new', element: <NewPlacePage /> },
  { path: '/admin/places/:placeId', element: <EditPlacePage /> },
]

const admin = makeAuth({ user: makeUser({ role: 'admin' }) })
const meta = { current_page: 1, last_page: 1, per_page: 20, total: 1 }

const citadel: Place = {
  id: 3,
  name: 'قلعة دمشق',
  description: 'قلعة أيوبية.',
  governorate_id: 1,
  governorate_name: 'دمشق',
  latitude: '33.5116670',
  longitude: '36.3019440',
  is_always_open: false,
  estimated_duration_minutes: 75,
  activity_level: 'active',
  entry_price: '3.00',
  is_outdoor: true,
  avg_rating: '4.40',
  ratings_count: 5,
  is_active: true,
  main_image_url: 'http://x/1.jpg',
  interests: [],
  working_hours: [{ day_of_week: 0, opens_at: '09:00', closes_at: '17:00' }],
  images: [
    { id: 10, url: 'http://x/1.jpg', author: 'Bernard Gagnon', license: 'CC BY-SA 3.0', license_url: null, source_url: 'https://commons.wikimedia.org/x', sort_order: 0 },
    { id: 11, url: 'http://x/2.jpg', author: 'Smart Journey team', license: 'CC BY 4.0', license_url: null, source_url: null, sort_order: 1 },
  ],
}

const lookups = [
  { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }] } },
  { url: '/interests', body: { data: [] } },
]

afterEach(() => {
  vi.restoreAllMocks()
})

describe('admin places list', () => {
  it('lists places and shows why a place in use cannot be deleted', async () => {
    mockApi([
      ...lookups,
      { url: '/admin/places', body: { data: [citadel, { ...citadel, id: 4, name: 'متحف مغلق', is_active: false }], meta } },
      { method: 'DELETE', url: '/admin/places/3', status: 409, body: { message: 'لا يمكن حذف المكان لأن له تقييمات أو يظهر في خطط رحلات. يمكنك إلغاء تفعيله بدلاً من ذلك.' } },
    ])
    renderRoutes(routes, { path: '/admin/places', auth: admin })

    const row = (await screen.findByRole('link', { name: 'قلعة دمشق' })).closest('tr')!
    expect(within(screen.getByRole('link', { name: 'متحف مغلق' }).closest('tr')!).getByText('غير مفعّل')).toBeInTheDocument()

    await userEvent.click(within(row).getByRole('button', { name: 'حذف' }))
    await acceptConfirm()

    expect(await screen.findByText(/يمكنك إلغاء تفعيله بدلاً من ذلك/)).toBeInTheDocument()
  })
})

describe('place form', () => {
  it('creates a place with its weekly hours and opens it', async () => {
    const requests = mockApi([
      ...lookups,
      { method: 'POST', url: '/admin/places', status: 201, body: { data: { ...citadel, id: 9 } } },
      { url: '/admin/places/9', body: { data: { ...citadel, id: 9 } } },
    ])
    const { router } = renderRoutes(routes, { path: '/admin/places/new', auth: admin })

    await userEvent.type(screen.getByLabelText('اسم المكان'), 'قصر العظم')
    await userEvent.selectOptions(await screen.findByLabelText('المحافظة'), '1')
    expect(screen.queryByLabelText('خط العرض')).not.toBeInTheDocument()
    expect(screen.queryByLabelText('خط الطول')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'تحديد الموقع على الخريطة' }))
    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    await userEvent.type(screen.getByLabelText('سعر الدخول (دولار)'), '3')
    await userEvent.click(screen.getByLabelText('الأحد — مفتوح'))
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء المكان' }))
    expect(await screen.findByText('يرجى اختيار مستوى النشاط.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)

    await userEvent.selectOptions(screen.getByLabelText('مستوى النشاط'), 'هادئ')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء المكان' }))

    await waitFor(() => expect(router.state.location.pathname).toBe('/admin/places/9'))
    expect(requests.find((request) => request.method === 'POST')?.data).toEqual({
      governorate_id: 1,
      name: 'قصر العظم',
      description: null,
      latitude: 33.5102,
      longitude: 36.3069,
      is_always_open: false,
      hours: [{ day_of_week: 1, opens_at: '09:00', closes_at: '17:00' }],
      estimated_duration_minutes: null,
      activity_level: 'calm',
      entry_price: 3,
      is_outdoor: false,
      is_active: true,
      interest_ids: [],
    })
  })

  it('finds a place by name and uses the result as the location', async () => {
    const requests = mockApi([
      ...lookups,
      { url: '/geocode', body: { data: [{ display_name: 'قصر العظم، دمشق', latitude: 33.51, longitude: 36.3 }], meta: { status: 'ok' } } },
      { method: 'POST', url: '/admin/places', status: 201, body: { data: { ...citadel, id: 9 } } },
      { url: '/admin/places/9', body: { data: { ...citadel, id: 9 } } },
    ])
    renderRoutes(routes, { path: '/admin/places/new', auth: admin })

    await userEvent.type(screen.getByLabelText('اسم المكان'), 'قصر العظم')
    await userEvent.selectOptions(await screen.findByLabelText('المحافظة'), '1')
    await userEvent.click(screen.getByRole('button', { name: 'تحديد الموقع على الخريطة' }))
    await userEvent.type(screen.getByLabelText('ابحث عن مكان بالاسم'), 'قصر العظم')
    expect(requests.some((request) => request.url === '/geocode')).toBe(false)
    await userEvent.type(screen.getByLabelText('ابحث عن مكان بالاسم'), '{Enter}')
    await userEvent.click(await screen.findByRole('button', { name: 'قصر العظم، دمشق' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    await userEvent.click(screen.getByLabelText('الأحد — مفتوح'))
    await userEvent.selectOptions(screen.getByLabelText('مستوى النشاط'), 'حركي')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء المكان' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'POST')).toBe(true))
    expect(requests.filter((request) => request.url === '/geocode')).toHaveLength(1)
    expect(requests.find((request) => request.url === '/geocode')?.params).toEqual({ q: 'قصر العظم' })
    expect(requests.find((request) => request.method === 'POST')?.data).toMatchObject({ latitude: 33.51, longitude: 36.3 })
  })

  it('requires a location, refuses a tap outside Syria and checks that hours or always-open are set', async () => {
    const requests = mockApi(lookups)
    renderRoutes(routes, { path: '/admin/places/new', auth: admin })

    await userEvent.type(screen.getByLabelText('اسم المكان'), 'مكان')
    await userEvent.selectOptions(await screen.findByLabelText('المحافظة'), '1')
    await userEvent.click(screen.getByRole('button', { name: 'تحديد الموقع على الخريطة' }))
    await userEvent.click(screen.getByRole('button', { name: 'نقر خارج سوريا' }))
    expect(screen.getByText('هذا الموقع خارج سوريا.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تأكيد الموقع' })).toBeDisabled()
    await userEvent.click(screen.getByRole('button', { name: 'إلغاء' }))
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء المكان' }))

    expect(await screen.findByText('حدد موقع المكان على الخريطة.')).toBeInTheDocument()
    expect(screen.getByText('حدد ساعات العمل أو اختر أن المكان مفتوح دائماً.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'POST')).toBe(false)

    await userEvent.click(screen.getByLabelText('مفتوح دائماً'))
    expect(screen.queryByRole('group', { name: 'السبت' })).not.toBeInTheDocument()
  })

  it('maps a server hours error back to the right day', async () => {
    mockApi([
      ...lookups,
      { url: '/admin/places/3', body: { data: citadel } },
      { method: 'PUT', url: '/admin/places/3', status: 422, body: { errors: { 'hours.0.closes_at': ['يجب أن يكون وقت الإغلاق بعد وقت الفتح.'] } } },
    ])
    renderRoutes(routes, { path: '/admin/places/3', auth: admin })

    const saturday = await screen.findByRole('group', { name: 'السبت' })
    expect(within(saturday).getByLabelText('من (1)')).toHaveValue('09:00')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ التعديل' }))

    expect(await within(saturday).findByText('يجب أن يكون وقت الإغلاق بعد وقت الفتح.')).toBeInTheDocument()
  })
})

describe('place images', () => {
  function renderEditor(extra: Parameters<typeof mockApi>[0] = []) {
    const requests = mockApi([...lookups, { url: '/admin/places/3', body: { data: citadel } }, ...extra])
    renderRoutes(routes, { path: '/admin/places/3', auth: admin })
    return requests
  }

  it('marks the main image and lets another become main', async () => {
    const requests = renderEditor([{ method: 'PUT', url: '/admin/places/3/main-image', body: { data: citadel } }])

    const list = await screen.findByRole('list', { name: 'صور المكان' })
    const [first, second] = within(list).getAllByRole('listitem')
    expect(within(first).getByText('الصورة الرئيسية')).toBeInTheDocument()
    expect(within(first).queryByRole('button', { name: 'تعيين كصورة رئيسية' })).not.toBeInTheDocument()

    await userEvent.click(within(second).getByRole('button', { name: 'تعيين كصورة رئيسية' }))

    await waitFor(() => expect(requests.find((request) => request.url.endsWith('/main-image'))?.data).toEqual({ image_id: 11 }))
  })

  it('requires an author and a license before uploading, and sends the credits with the file', async () => {
    const requests = renderEditor([{ method: 'POST', url: '/admin/places/3/images', body: { data: citadel } }])
    const upload = await screen.findByRole('form', { name: 'رفع صورة' })

    await userEvent.upload(within(upload).getByLabelText('الصورة'), new File(['img'], 'photo.jpg', { type: 'image/jpeg' }))
    await userEvent.click(within(upload).getByRole('button', { name: 'رفع الصورة' }))
    expect(await within(upload).findByText('حقل صاحب الصورة مطلوب.')).toBeInTheDocument()
    expect(within(upload).getByText('حقل الترخيص مطلوب.')).toBeInTheDocument()

    await userEvent.type(within(upload).getByLabelText('صاحب الصورة'), 'Smart Journey team')
    await userEvent.type(within(upload).getByLabelText('الترخيص'), 'CC BY 4.0')
    await userEvent.click(within(upload).getByRole('button', { name: 'رفع الصورة' }))

    await waitFor(() => expect(requests.some((request) => request.url === '/admin/places/3/images')).toBe(true))
    const body = requests.find((request) => request.url === '/admin/places/3/images')!.data as FormData
    expect(body.get('author')).toBe('Smart Journey team')
    expect(body.get('license')).toBe('CC BY 4.0')
    expect(body.has('source_url')).toBe(false)
    expect((body.get('image') as File).name).toBe('photo.jpg')
  })

  it('edits the credits of an image', async () => {
    const requests = renderEditor([{ method: 'PUT', url: '/admin/place-images/11', body: { data: citadel } }])

    const second = within(await screen.findByRole('list', { name: 'صور المكان' })).getAllByRole('listitem')[1]
    await userEvent.click(within(second).getByRole('button', { name: 'تعديل البيانات' }))
    await userEvent.type(within(second).getByLabelText('رابط المصدر (اختياري)'), 'https://smartjourney.example/photos/2')
    await userEvent.click(within(second).getByRole('button', { name: 'حفظ البيانات' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/admin/place-images/11')?.data).toEqual({
        author: 'Smart Journey team',
        license: 'CC BY 4.0',
        license_url: null,
        source_url: 'https://smartjourney.example/photos/2',
      }),
    )
  })
})
