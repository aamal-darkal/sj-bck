import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { BookingConfigSection } from '../components/BookingConfigSection'
import type { Integration } from '../types'
import { IntegrationPage } from './IntegrationPage'

const routes: RouteObject[] = [
  { path: '/provider/integration', element: <IntegrationPage /> },
  { path: '/provider/services/:serviceId', element: <BookingConfigSection serviceId={4} /> },
]

const auth = makeAuth({ user: makeUser({ role: 'provider' }) })

const saved: Integration = {
  base_url: 'https://booking.example.com',
  status_path: '/bookings/{reference}',
  status_method: 'GET',
  cancel_path: '/bookings/{reference}/cancel',
  cancel_method: 'POST',
  has_token: true,
  updated_at: '2026-12-01T10:00:00+00:00',
}

afterEach(() => {
  vi.restoreAllMocks()
})

describe('booking integration', () => {
  it('creates an integration without a token and warns that calls are unauthenticated', async () => {
    const requests = mockApi([
      { url: '/provider/integration', body: { data: null } },
      { method: 'PUT', url: '/provider/integration', body: { data: { ...saved, cancel_path: null, has_token: false }, meta: { warning: null } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    await userEvent.type(within(form).getByLabelText('العنوان الأساسي'), 'https://booking.example.com')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({
        base_url: 'https://booking.example.com',
        status_path: '/bookings/{reference}',
        status_method: 'GET',
        cancel_path: null,
        cancel_method: 'POST',
        auth_token: null,
      }),
    )
    expect(await screen.findByText(/تُرسل المنصة طلبات الحجز دون مصادقة/)).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'اختبار الاتصال' })).toBeInTheDocument()
  })

  it('saves a first integration with its token', async () => {
    const requests = mockApi([
      { url: '/provider/integration', body: { data: null } },
      { method: 'PUT', url: '/provider/integration', body: { data: saved, meta: { warning: null } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    expect(within(form).queryByText(/دون مصادقة/)).not.toBeInTheDocument()
    await userEvent.type(within(form).getByLabelText('العنوان الأساسي'), 'https://booking.example.com')
    await userEvent.type(within(form).getByLabelText('الرمز (اختياري)'), 'secret-token')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({
        base_url: 'https://booking.example.com',
        status_path: '/bookings/{reference}',
        status_method: 'GET',
        cancel_path: null,
        cancel_method: 'POST',
        auth_token: 'secret-token',
      }),
    )
    expect(await screen.findByText('تم حفظ إعدادات ربط الحجز.')).toBeInTheDocument()
  })

  it('keeps the saved token when left empty and shows the server warning', async () => {
    const warning = 'تغيّر العنوان الأساسي ولديك حجوزات قائمة؛ ستُتابَع حالتها وإلغاؤها على العنوان الجديد.'
    const requests = mockApi([
      { url: '/provider/integration', body: { data: saved } },
      { method: 'PUT', url: '/provider/integration', body: { data: { ...saved, base_url: 'https://new.example.com' }, meta: { warning } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    expect(within(form).getByText('الرمز محفوظ')).toBeInTheDocument()
    expect(within(form).queryByLabelText('رمز جديد')).not.toBeInTheDocument()
    await userEvent.clear(within(form).getByLabelText('العنوان الأساسي'))
    await userEvent.type(within(form).getByLabelText('العنوان الأساسي'), 'https://new.example.com')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))

    expect(await screen.findByText(warning)).toBeInTheDocument()
    expect((requests.find((request) => request.method === 'PUT')!.data as { auth_token: string | null }).auth_token).toBeNull()
  })

  it('checks the paths and shows server errors such as an internal address', async () => {
    mockApi([
      { url: '/provider/integration', body: { data: saved } },
      { method: 'PUT', url: '/provider/integration', status: 422, body: { errors: { base_url: ['لا يُقبل عنوان داخلي أو محلي؛ أدخل العنوان العام لنظام الحجز.'] } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    await userEvent.clear(within(form).getByLabelText('مسار الاستعلام عن الحالة'))
    await userEvent.type(within(form).getByLabelText('مسار الاستعلام عن الحالة'), '/bookings/status')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))
    expect(await within(form).findByText('يجب أن يحتوي المسار على {reference} مكان رقم الحجز.')).toBeInTheDocument()

    await userEvent.clear(within(form).getByLabelText('مسار الاستعلام عن الحالة'))
    await userEvent.type(within(form).getByLabelText('مسار الاستعلام عن الحالة'), '/bookings/{{reference}')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))
    expect(await within(form).findByText('لا يُقبل عنوان داخلي أو محلي؛ أدخل العنوان العام لنظام الحجز.')).toBeInTheDocument()
  })

  it('tests the connection and removes the integration after confirmation', async () => {
    vi.spyOn(window, 'confirm').mockReturnValue(true)
    const requests = mockApi([
      { url: '/provider/integration', body: { data: saved } },
      { method: 'POST', url: '/provider/integration/test', body: { data: { ok: false, message: 'وصلنا إلى نظام الحجز لكنه رفض رمز المصادقة.', http_status: 401 } } },
      { method: 'DELETE', url: '/provider/integration', status: 204 },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    await userEvent.click(await screen.findByRole('button', { name: 'اختبار الاتصال' }))
    expect(await screen.findByText('وصلنا إلى نظام الحجز لكنه رفض رمز المصادقة.')).toBeInTheDocument()

    await userEvent.click(screen.getByRole('button', { name: 'إزالة الربط' }))
    await waitFor(() => expect(requests.some((request) => request.method === 'DELETE')).toBe(true))
    await waitFor(() => expect(screen.queryByRole('button', { name: 'اختبار الاتصال' })).not.toBeInTheDocument())
  })
})

describe('saved token', () => {
  const putBody = (requests: ReturnType<typeof mockApi>) => requests.filter((request) => request.method === 'PUT').map((request) => request.data)

  it('replaces the token from an empty field opened by the pencil', async () => {
    const requests = mockApi([
      { url: '/provider/integration', body: { data: saved } },
      { method: 'PUT', url: '/provider/integration', body: { data: { ...saved, updated_at: '2026-12-02T10:00:00+00:00' }, meta: { warning: null } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    await userEvent.click(within(form).getByRole('button', { name: 'تغيير رمز المصادقة' }))
    const field = within(form).getByLabelText('رمز جديد')
    expect(field).toHaveValue('')
    expect(field).toHaveAttribute('type', 'password')
    await userEvent.type(field, 'rotated-token')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))

    await waitFor(() => expect(putBody(requests)).toHaveLength(1))
    expect(putBody(requests)[0]).toMatchObject({ auth_token: 'rotated-token' })
    expect(putBody(requests)[0]).not.toHaveProperty('remove_token')
    expect(await screen.findByText('تم حفظ إعدادات ربط الحجز.')).toBeInTheDocument()
  })

  it('keeps the saved token when the field is closed again or left empty', async () => {
    const requests = mockApi([
      { url: '/provider/integration', body: { data: saved } },
      { method: 'PUT', url: '/provider/integration', body: { data: saved, meta: { warning: null } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    await userEvent.click(within(form).getByRole('button', { name: 'تغيير رمز المصادقة' }))
    await userEvent.type(within(form).getByLabelText('رمز جديد'), 'typed-by-mistake')
    await userEvent.click(within(form).getByRole('button', { name: 'إبقاء الرمز المحفوظ' }))
    expect(within(form).queryByLabelText('رمز جديد')).not.toBeInTheDocument()
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ' }))

    await waitFor(() => expect(putBody(requests)).toHaveLength(1))
    expect(putBody(requests)[0]).toMatchObject({ auth_token: null })
    expect(putBody(requests)[0]).not.toHaveProperty('remove_token')
  })

  it('removes the token only after confirmation, with the explicit flag', async () => {
    const confirm = vi.spyOn(window, 'confirm').mockReturnValueOnce(false).mockReturnValueOnce(true)
    const requests = mockApi([
      { url: '/provider/integration', body: { data: saved } },
      { method: 'PUT', url: '/provider/integration', body: { data: { ...saved, has_token: false, updated_at: '2026-12-02T10:00:00+00:00' }, meta: { warning: null } } },
    ])
    renderRoutes(routes, { path: '/provider/integration', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات ربط الحجز' })
    await userEvent.click(within(form).getByRole('button', { name: 'إزالة الرمز' }))
    expect(putBody(requests)).toHaveLength(0)

    await userEvent.click(within(form).getByRole('button', { name: 'إزالة الرمز' }))
    await waitFor(() => expect(putBody(requests)).toHaveLength(1))
    expect(confirm).toHaveBeenCalledTimes(2)
    expect(putBody(requests)[0]).toEqual({
      base_url: saved.base_url,
      status_path: saved.status_path,
      status_method: saved.status_method,
      cancel_path: saved.cancel_path,
      cancel_method: saved.cancel_method,
      auth_token: null,
      remove_token: true,
    })
    expect(await screen.findByText('تمت إزالة رمز المصادقة.')).toBeInTheDocument()
    expect(screen.getByText(/تُرسل المنصة طلبات الحجز دون مصادقة/)).toBeInTheDocument()
    expect(screen.queryByText('الرمز محفوظ')).not.toBeInTheDocument()
  })
})

describe('service booking settings', () => {
  it('saves the create path, the chosen request fields and an extra response field', async () => {
    const requests = mockApi([
      { url: '/provider/services/4/booking-config', body: { data: null } },
      {
        method: 'PUT',
        url: '/provider/services/4/booking-config',
        body: { data: { create_path: '/services/room/bookings', http_method: 'POST', request_fields: ['start_date'], response_fields: [] } },
      },
    ])
    renderRoutes(routes, { path: '/provider/services/4', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات حجز الخدمة' })
    await userEvent.type(within(form).getByLabelText('مسار إنشاء الحجز'), '/services/room/bookings')
    await userEvent.click(within(form).getByLabelText('هاتف السائح، إن وُجد (customer_phone)'))
    await userEvent.click(within(form).getByLabelText('بريد السائح (customer_email)'))
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة حقل' }))
    await userEvent.type(within(form).getByLabelText('اسم الحقل 1'), 'confirmation_code')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ إعدادات الحجز' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PUT')?.data).toMatchObject({
        create_path: '/services/room/bookings',
        http_method: 'POST',
        response_fields: [{ name: 'confirmation_code', type: 'string' }],
      }),
    )
    const fields = (requests.find((request) => request.method === 'PUT')!.data as { request_fields: string[] }).request_fields
    expect([...fields].sort()).toEqual(['customer_name', 'customer_phone', 'end_date', 'persons', 'start_date'])
  })

  it('defines the fields the tourist is asked for, with the options of a list field', async () => {
    const requests = mockApi([
      { url: '/provider/services/4/booking-config', body: { data: { create_path: '/b', http_method: 'POST', request_fields: ['persons'], response_fields: [], booking_fields: [] } } },
      { method: 'PUT', url: '/provider/services/4/booking-config', body: { data: { create_path: '/b', http_method: 'POST', request_fields: ['persons'], response_fields: [], booking_fields: [] } } },
    ])
    renderRoutes(routes, { path: '/provider/services/4', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات حجز الخدمة' })
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة حقل للحجز' }))
    await userEvent.type(within(form).getByLabelText('مفتاح حقل الحجز 1'), 'room_type')
    await userEvent.type(within(form).getByLabelText('عنوان حقل الحجز 1'), 'نوع الغرفة')
    await userEvent.selectOptions(within(form).getByLabelText('نوع حقل الحجز 1'), 'select')
    await userEvent.type(within(form).getByLabelText('خيارات حقل الحجز 1'), 'مفردة{enter}مزدوجة{enter}')
    await userEvent.click(within(form).getByLabelText('إلزامي (حقل الحجز 1)'))
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ إعدادات الحجز' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PUT')?.data).toMatchObject({
        booking_fields: [{ key: 'room_type', label: 'نوع الغرفة', type: 'select', required: true, options: ['مفردة', 'مزدوجة'] }],
      }),
    )
  })

  it('refuses reserved, repeated and incomplete booking fields', async () => {
    const requests = mockApi([{ url: '/provider/services/4/booking-config', body: { data: { create_path: '/b', http_method: 'POST', request_fields: ['persons'], response_fields: [] } } }])
    renderRoutes(routes, { path: '/provider/services/4', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات حجز الخدمة' })
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة حقل للحجز' }))
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة حقل للحجز' }))
    await userEvent.type(within(form).getByLabelText('مفتاح حقل الحجز 1'), 'persons')
    await userEvent.type(within(form).getByLabelText('عنوان حقل الحجز 1'), 'x')
    await userEvent.type(within(form).getByLabelText('مفتاح حقل الحجز 2'), 'size')
    await userEvent.type(within(form).getByLabelText('عنوان حقل الحجز 2'), 'x')
    await userEvent.selectOptions(within(form).getByLabelText('نوع حقل الحجز 2'), 'select')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ إعدادات الحجز' }))

    expect(await within(form).findByText('هذا المفتاح تستخدمه المنصة، اختر مفتاحاً آخر.')).toBeInTheDocument()
    expect(within(form).getByText('أدخل خياراً واحداً على الأقل.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'PUT')).toBe(false)

    await userEvent.click(within(form).getByRole('button', { name: 'إزالة حقل الحجز 1' }))
    expect(within(form).queryByLabelText('مفتاح حقل الحجز 2')).not.toBeInTheDocument()
  })

  it('shows a server error on the booking field it belongs to', async () => {
    mockApi([
      { url: '/provider/services/4/booking-config', body: { data: { create_path: '/b', http_method: 'POST', request_fields: ['persons'], response_fields: [], booking_fields: [{ key: 'notes', label: 'ملاحظات', type: 'text', required: false }] } } },
      { method: 'PUT', url: '/provider/services/4/booking-config', status: 422, body: { message: 'x', errors: { 'booking_fields.0.label': ['عنوان الحقل غير صالح.'] } } },
    ])
    renderRoutes(routes, { path: '/provider/services/4', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات حجز الخدمة' })
    expect(within(form).getByLabelText('مفتاح حقل الحجز 1')).toHaveValue('notes')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ إعدادات الحجز' }))

    expect(await within(form).findByText('عنوان الحقل غير صالح.')).toBeInTheDocument()
  })

  it('refuses no request fields and the reserved response names', async () => {
    const requests = mockApi([{ url: '/provider/services/4/booking-config', body: { data: { create_path: '/b', http_method: 'POST', request_fields: ['persons'], response_fields: [] } } }])
    renderRoutes(routes, { path: '/provider/services/4', auth })

    const form = await screen.findByRole('form', { name: 'إعدادات حجز الخدمة' })
    await userEvent.click(within(form).getByLabelText('عدد الأشخاص (persons)'))
    await userEvent.click(within(form).getByRole('button', { name: 'إضافة حقل' }))
    await userEvent.type(within(form).getByLabelText('اسم الحقل 1'), 'status')
    await userEvent.click(within(form).getByRole('button', { name: 'حفظ إعدادات الحجز' }))

    expect(await within(form).findByText('اختر حقلاً واحداً على الأقل.')).toBeInTheDocument()
    expect(within(form).getByText('الحقلان reference و status مطلوبان دائماً ولا حاجة لإضافتهما.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'PUT')).toBe(false)
  })
})
