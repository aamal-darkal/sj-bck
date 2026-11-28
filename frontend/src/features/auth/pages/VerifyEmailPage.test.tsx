import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { authKeys } from '../hooks/authKeys'
import type { User } from '../types'
import { VerifyEmailPage } from './VerifyEmailPage'

const routes: RouteObject[] = [
  { path: '/', element: <p>الرئيسية</p> },
  { path: '/login', element: <p>صفحة الدخول</p> },
  { path: '/verify-email', element: <VerifyEmailPage /> },
]

const unverified = makeUser({ email: 'typo@example.com', email_verified: false })

function renderPage(user = unverified) {
  return renderRoutes(routes, { path: '/verify-email', auth: makeAuth({ user }) })
}

describe('verify email page', () => {
  it('tells the user where the link was sent', () => {
    renderPage()

    expect(screen.getByText('typo@example.com')).toBeInTheDocument()
    expect(screen.getByText('لا يمكنك استخدام حسابك في المنصة قبل تأكيد بريدك الإلكتروني.')).toBeInTheDocument()
  })

  it('resends the link and shows the server message', async () => {
    const requests = mockApi([{ method: 'POST', url: '/auth/email/verification-notification', body: { message: 'تم إرسال رابط التأكيد.' } }])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'إعادة إرسال الرابط' }))

    expect(await screen.findByText('تم إرسال رابط التأكيد.')).toBeInTheDocument()
    expect(requests).toHaveLength(1)
  })

  it('shows the rate limit message when resending too often', async () => {
    mockApi([
      {
        method: 'POST',
        url: '/auth/email/verification-notification',
        status: 429,
        body: { message: 'يمكنك طلب رابط تأكيد جديد بعد دقيقة.', reason: 'verification_throttled' },
      },
    ])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'إعادة إرسال الرابط' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('يمكنك طلب رابط تأكيد جديد بعد دقيقة.')
  })

  it('says so when the account is still unverified after checking', async () => {
    mockApi([{ url: '/auth/me', body: { data: unverified } }])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'تحققت، متابعة' }))

    expect(await screen.findByText('لم يُؤكَّد بريدك بعد. افتح الرابط المرسل إليك، أو اطلب رابطاً جديداً.')).toBeInTheDocument()
  })

  it('continues to the home page once the server reports the email verified', async () => {
    mockApi([{ url: '/auth/me', body: { data: { ...unverified, email_verified: true } } }])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'تحققت، متابعة' }))

    expect(await screen.findByText('الرئيسية')).toBeInTheDocument()
  })

  it('sends an already verified user to the home page', async () => {
    renderPage(makeUser())

    expect(await screen.findByText('الرئيسية')).toBeInTheDocument()
  })

  it('lets the user log out', async () => {
    const requests = mockApi([{ method: 'POST', url: '/auth/logout', status: 204 }])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'تسجيل الخروج' }))

    expect(await screen.findByText('صفحة الدخول')).toBeInTheDocument()
    expect(requests[0].url).toBe('/auth/logout')
  })

  it('validates the new email before sending it', async () => {
    const requests = mockApi([])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'غيّره' }))
    await userEvent.type(screen.getByLabelText('البريد الإلكتروني الجديد'), 'not-an-email')
    await userEvent.click(screen.getByRole('button', { name: 'تغيير البريد' }))

    expect(await screen.findByText('يجب أن يكون البريد الإلكتروني صحيحاً.')).toBeInTheDocument()
    expect(requests).toHaveLength(0)
  })

  it('changes the email and shows the success message', async () => {
    const requests = mockApi([
      {
        method: 'PUT',
        url: '/auth/email',
        body: { data: { ...unverified, email: 'sara@example.com' }, message: 'تم تغيير البريد الإلكتروني، وأرسلنا رابط التأكيد إلى العنوان الجديد.' },
      },
    ])
    const { queryClient } = renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'غيّره' }))
    await userEvent.type(screen.getByLabelText('البريد الإلكتروني الجديد'), 'sara@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'تغيير البريد' }))

    expect(await screen.findByText('تم تغيير البريد الإلكتروني، وأرسلنا رابط التأكيد إلى العنوان الجديد.')).toBeInTheDocument()
    expect(requests[0].data).toEqual({ email: 'sara@example.com' })
    expect(queryClient.getQueryData<User>(authKeys.me)?.email).toBe('sara@example.com')
    expect(screen.queryByLabelText('البريد الإلكتروني الجديد')).not.toBeInTheDocument()
  })

  it('shows the server error for an email that is already taken', async () => {
    mockApi([{ method: 'PUT', url: '/auth/email', status: 422, body: { errors: { email: ['قيمة حقل البريد الإلكتروني مستخدمة من قبل.'] } } }])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'غيّره' }))
    await userEvent.type(screen.getByLabelText('البريد الإلكتروني الجديد'), 'taken@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'تغيير البريد' }))

    expect(await screen.findByText('قيمة حقل البريد الإلكتروني مستخدمة من قبل.')).toBeInTheDocument()
  })

  it('shows the rate limit message when changing the email too often', async () => {
    mockApi([
      {
        method: 'PUT',
        url: '/auth/email',
        status: 429,
        body: { message: 'يمكنك طلب رابط تأكيد جديد بعد دقيقة.', reason: 'verification_throttled' },
      },
    ])
    renderPage()

    await userEvent.click(screen.getByRole('button', { name: 'غيّره' }))
    await userEvent.type(screen.getByLabelText('البريد الإلكتروني الجديد'), 'sara@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'تغيير البريد' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('يمكنك طلب رابط تأكيد جديد بعد دقيقة.')
  })
})
