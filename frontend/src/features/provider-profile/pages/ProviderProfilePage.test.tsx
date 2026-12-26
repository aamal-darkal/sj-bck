import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { MapViewProps } from '../../map/components/MapView'
import type { FullProfile } from '../types'
import { ProviderProfilePage } from './ProviderProfilePage'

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

const routes = [{ path: '/provider/profile', element: <ProviderProfilePage /> }]
const auth = makeAuth({ user: makeUser({ role: 'provider' }) })

const profile: FullProfile = {
  id: 5,
  main_category_id: 1,
  main_category_name: 'فندق',
  business_name: 'فندق الياسمين',
  description: 'فندق تراثي.',
  governorate_id: 1,
  latitude: '33.5112000',
  longitude: '36.3069000',
  main_image_url: null,
  account_status: 'approved',
  review_note: null,
  sub_category_ids: [11],
  interest_ids: [],
  contacts: [{ id: 1, type: 'phone', value: '+963 11 123 4567', is_primary: true, is_public: true }],
  working_hours: [
    { day_of_week: 1, opens_at: '09:00', closes_at: '13:00' },
    { day_of_week: 1, opens_at: '16:00', closes_at: '21:00' },
  ],
  images: [],
}

const categories = [{ id: 1, name: 'فندق', offers_group_trips: false, trip_types: [], sub_categories: [{ id: 11, category_id: 1, name: 'فندق تراثي' }, { id: 12, category_id: 1, name: 'شقق' }] }]

function mockProfile(current: FullProfile = profile, extra: Parameters<typeof mockApi>[0] = []) {
  return mockApi([
    { url: '/provider/profile', body: { data: current } },
    { url: '/categories', body: { data: categories } },
    { url: '/interests', body: { data: [] } },
    { url: '/governorates', body: { data: [{ id: 1, name: 'دمشق' }, { id: 3, name: 'حلب' }] } },
    ...extra,
  ])
}

describe('provider profile page', () => {
  it('fills the details and saves location and sub-categories', async () => {
    const requests = mockProfile(profile, [{ method: 'PUT', url: '/provider/profile', body: { data: profile } }])
    renderRoutes(routes, { path: '/provider/profile', auth })

    expect(await screen.findByLabelText('اسم المنشأة')).toHaveValue('فندق الياسمين')
    expect(screen.getByText('التصنيف الرئيسي: فندق (لا يمكن تغييره)')).toBeInTheDocument()
    expect(await screen.findByLabelText('فندق تراثي')).toBeChecked()

    await waitFor(() => expect(screen.getByLabelText('المحافظة')).toHaveValue('1'))
    expect(screen.queryByLabelText(/انقل كل خدماتي/)).not.toBeInTheDocument()
    await userEvent.selectOptions(screen.getByLabelText('المحافظة'), '3')
    expect(screen.getByLabelText(/انقل كل خدماتي/)).not.toBeChecked()
    await userEvent.click(screen.getByLabelText(/انقل كل خدماتي/))
    await userEvent.click(screen.getByLabelText('شقق'))
    expect(screen.queryByLabelText('خط العرض')).not.toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: 'إزالة الموقع' }))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ البيانات' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/provider/profile' && request.method === 'PUT')?.data).toEqual({
        business_name: 'فندق الياسمين',
        description: 'فندق تراثي.',
        governorate_id: 3,
        apply_governorate_to_services: true,
        latitude: null,
        longitude: null,
        sub_category_ids: [11, 12],
        interest_ids: [],
      }),
    )
  })

  it('sets the location by tapping the map, starting at the saved one', async () => {
    const requests = mockProfile(profile, [{ method: 'PUT', url: '/provider/profile', body: { data: profile } }])
    renderRoutes(routes, { path: '/provider/profile', auth })
    await screen.findByLabelText('اسم المنشأة')

    await userEvent.click(screen.getByRole('button', { name: 'تعديل الموقع على الخريطة' }))
    expect(screen.getByRole('region')).toHaveAttribute('data-start', JSON.stringify({ latitude: 33.5112, longitude: 36.3069, zoom: 13 }))
    await userEvent.click(screen.getByRole('button', { name: 'نقر داخل سوريا' }))
    await userEvent.click(screen.getByRole('button', { name: 'تأكيد الموقع' }))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ البيانات' }))

    await waitFor(() => expect(requests.some((request) => request.method === 'PUT')).toBe(true))
    expect(requests.find((request) => request.method === 'PUT')?.data).toMatchObject({ latitude: 33.4, longitude: 36.2 })
  })

  it('offers to set a location when the profile has none', async () => {
    mockProfile({ ...profile, latitude: null, longitude: null })
    renderRoutes(routes, { path: '/provider/profile', auth })

    expect(await screen.findByText('لم يُحدد موقع.')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'تحديد الموقع على الخريطة' })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'إزالة الموقع' })).not.toBeInTheDocument()
  })

  it('shows why a sub-category cannot be removed', async () => {
    mockProfile(profile, [
      {
        method: 'PUT',
        url: '/provider/profile',
        status: 422,
        body: { errors: { sub_category_ids: ['لا يمكن إزالة تصنيفات فرعية تستخدمها خدماتك: فندق تراثي'] } },
      },
    ])
    renderRoutes(routes, { path: '/provider/profile', auth })

    await userEvent.click(await screen.findByLabelText('فندق تراثي'))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ البيانات' }))

    expect(await screen.findByText('لا يمكن إزالة تصنيفات فرعية تستخدمها خدماتك: فندق تراثي')).toBeInTheDocument()
  })

  it('edits contacts and checks their format and single primary per type', async () => {
    const requests = mockProfile(profile, [{ method: 'PUT', url: '/provider/contacts', body: { data: profile } }])
    renderRoutes(routes, { path: '/provider/profile', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'إضافة وسيلة' }))
    const second = screen.getByRole('group', { name: 'وسيلة التواصل 2' })
    await userEvent.type(within(second).getByLabelText('القيمة'), 'call me')
    await userEvent.click(within(second).getByLabelText('أساسية'))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ وسائل التواصل' }))

    expect(await screen.findByText('أدخل رقم هاتف صحيحاً، مثل +963 11 123 4567.')).toBeInTheDocument()
    expect(screen.getByText('يمكن تحديد وسيلة أساسية واحدة فقط لكل نوع.')).toBeInTheDocument()

    await userEvent.selectOptions(within(second).getByLabelText('النوع'), 'website')
    await userEvent.clear(within(second).getByLabelText('القيمة'))
    await userEvent.type(within(second).getByLabelText('القيمة'), 'https://yasmin.example.com')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ وسائل التواصل' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/provider/contacts')?.data).toEqual({
        contacts: [
          { type: 'phone', value: '+963 11 123 4567', is_primary: true, is_public: true },
          { type: 'website', value: 'https://yasmin.example.com', is_primary: true, is_public: true },
        ],
      }),
    )
  })

  it('shows split shifts and sends only open days', async () => {
    const requests = mockProfile(profile, [{ method: 'PUT', url: '/provider/working-hours', body: { data: profile } }])
    renderRoutes(routes, { path: '/provider/profile', auth })

    const sunday = await screen.findByRole('group', { name: 'الأحد' })
    expect(within(sunday).getByLabelText('من (2)')).toHaveValue('16:00')

    const saturday = screen.getByRole('group', { name: 'السبت' })
    expect(within(saturday).getByText('مغلق')).toBeInTheDocument()
    await userEvent.click(within(saturday).getByLabelText('السبت — مفتوح'))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ ساعات العمل' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/provider/working-hours')?.data).toEqual({
        hours: [
          { day_of_week: 0, opens_at: '09:00', closes_at: '17:00' },
          { day_of_week: 1, opens_at: '09:00', closes_at: '13:00' },
          { day_of_week: 1, opens_at: '16:00', closes_at: '21:00' },
        ],
      }),
    )
  })

  it('checks shift times and maps server errors back to the right day', async () => {
    mockProfile(profile, [
      {
        method: 'PUT',
        url: '/provider/working-hours',
        status: 422,
        body: { errors: { 'hours.1.opens_at': ['تتداخل هذه الفترة مع فترة أخرى في اليوم نفسه.'] } },
      },
    ])
    renderRoutes(routes, { path: '/provider/profile', auth })

    const sunday = await screen.findByRole('group', { name: 'الأحد' })
    await userEvent.clear(within(sunday).getByLabelText('إلى (1)'))
    await userEvent.type(within(sunday).getByLabelText('إلى (1)'), '08:00')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ ساعات العمل' }))
    expect(await within(sunday).findByText('يجب أن يكون وقت الإغلاق بعد وقت الفتح.')).toBeInTheDocument()

    await userEvent.clear(within(sunday).getByLabelText('إلى (1)'))
    await userEvent.type(within(sunday).getByLabelText('إلى (1)'), '13:00')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ ساعات العمل' }))

    expect(await within(sunday).findByText('تتداخل هذه الفترة مع فترة أخرى في اليوم نفسه.')).toBeInTheDocument()
    expect(within(sunday).getByLabelText('من (2)')).toHaveAttribute('aria-invalid', 'true')
  })

  it('lets a pending provider edit and keeps a rejected profile read-only', async () => {
    mockProfile({ ...profile, account_status: 'pending' })
    const pending = renderRoutes(routes, { path: '/provider/profile', auth })
    expect(await screen.findByText(/أكمل بيانات ملفك/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'حفظ البيانات' })).toBeInTheDocument()
    pending.unmount()

    mockProfile({ ...profile, account_status: 'rejected' })
    renderRoutes(routes, { path: '/provider/profile', auth })
    expect(await screen.findByText(/يمكنك عرض ملفك فقط/)).toBeInTheDocument()
    expect(screen.getByLabelText('اسم المنشأة')).toBeDisabled()
    expect(screen.queryByRole('button', { name: 'حفظ البيانات' })).not.toBeInTheDocument()
  })
})
