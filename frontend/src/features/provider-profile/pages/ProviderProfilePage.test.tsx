import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { FullProfile } from '../types'
import { ProviderProfilePage } from './ProviderProfilePage'

const routes = [{ path: '/provider/profile', element: <ProviderProfilePage /> }]
const auth = makeAuth({ user: makeUser({ role: 'provider' }) })

const profile: FullProfile = {
  id: 5,
  main_category_id: 1,
  main_category_name: 'فندق',
  business_name: 'فندق الياسمين',
  description: 'فندق تراثي.',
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

    await userEvent.click(screen.getByLabelText('شقق'))
    await userEvent.clear(screen.getByLabelText('خط العرض'))
    await userEvent.clear(screen.getByLabelText('خط الطول'))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ البيانات' }))

    await waitFor(() =>
      expect(requests.find((request) => request.url === '/provider/profile' && request.method === 'PUT')?.data).toEqual({
        business_name: 'فندق الياسمين',
        description: 'فندق تراثي.',
        latitude: null,
        longitude: null,
        sub_category_ids: [11, 12],
        interest_ids: [],
      }),
    )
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
