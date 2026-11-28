import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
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
})
