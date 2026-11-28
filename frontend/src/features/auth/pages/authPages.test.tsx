import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import { VerifyEmailBanner } from '../components/VerifyEmailBanner'
import { ForgotPasswordPage } from './ForgotPasswordPage'
import { LoginPage } from './LoginPage'
import { RegisterPage } from './RegisterPage'
import { ResetPasswordPage } from './ResetPasswordPage'

const routes: RouteObject[] = [
  { path: '/', element: <p>الرئيسية</p> },
  { path: '/admin/users', element: <p>المستخدمون</p> },
  { path: '/login', element: <LoginPage /> },
  { path: '/register', element: <RegisterPage /> },
  { path: '/forgot-password', element: <ForgotPasswordPage /> },
  { path: '/reset-password', element: <ResetPasswordPage /> },
  { path: '/banner', element: <VerifyEmailBanner /> },
  { path: '/verify-email', element: <p>صفحة التأكيد</p> },
]

describe('auth pages', () => {
  it('validates the login form before sending it', async () => {
    const requests = mockApi([])
    renderRoutes(routes, { path: '/login' })

    await userEvent.click(screen.getByRole('button', { name: 'دخول' }))

    expect(await screen.findByText('يجب أن يكون البريد الإلكتروني صحيحاً.')).toBeInTheDocument()
    expect(requests).toHaveLength(0)
  })

  it('logs in, starts the session and opens the home page for the role', async () => {
    const admin = makeUser({ role: 'admin' })
    const requests = mockApi([{ method: 'POST', url: '/auth/login', body: { data: admin, token: 'token-1' } }])
    const auth = makeAuth()
    renderRoutes(routes, { path: '/login', auth })

    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'admin@example.com')
    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'password')
    await userEvent.click(screen.getByRole('button', { name: 'دخول' }))

    expect(await screen.findByText('المستخدمون')).toBeInTheDocument()
    expect(auth.startSession).toHaveBeenCalledWith('token-1', admin)
    expect(requests[0].data).toMatchObject({ email: 'admin@example.com', password: 'password' })
  })

  it('shows the server message for wrong credentials', async () => {
    mockApi([
      { method: 'POST', url: '/auth/login', status: 422, body: { errors: { email: ['بيانات الدخول غير صحيحة.'] } } },
    ])
    renderRoutes(routes, { path: '/login' })

    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'sara@example.com')
    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'wrong')
    await userEvent.click(screen.getByRole('button', { name: 'دخول' }))

    expect(await screen.findByText('بيانات الدخول غير صحيحة.')).toBeInTheDocument()
  })

  it('shows a blocked account message', async () => {
    mockApi([{ method: 'POST', url: '/auth/login', status: 403, body: { message: 'تم حظر هذا الحساب.' } }])
    renderRoutes(routes, { path: '/login' })

    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'sara@example.com')
    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'password')
    await userEvent.click(screen.getByRole('button', { name: 'دخول' }))

    expect(await screen.findByText('تم حظر هذا الحساب.')).toBeInTheDocument()
  })

  it('checks the password rules and confirmation on sign-up', async () => {
    renderRoutes(routes, { path: '/register' })

    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'onlyletters')
    await userEvent.type(screen.getByLabelText('تأكيد كلمة المرور'), 'different1')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الحساب' }))

    expect(await screen.findByText('يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.')).toBeInTheDocument()
    expect(screen.getByText('تأكيد كلمة المرور غير مطابق.')).toBeInTheDocument()
  })

  it('maps a taken email from the server onto the field', async () => {
    mockApi([
      { method: 'POST', url: '/auth/register', status: 422, body: { errors: { email: ['قيمة البريد الإلكتروني مستخدمة مسبقاً.'] } } },
    ])
    renderRoutes(routes, { path: '/register' })

    await userEvent.type(screen.getByLabelText('الاسم'), 'سارة')
    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'sara@example.com')
    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'secret123')
    await userEvent.type(screen.getByLabelText('تأكيد كلمة المرور'), 'secret123')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الحساب' }))

    expect(await screen.findByText('قيمة البريد الإلكتروني مستخدمة مسبقاً.')).toBeInTheDocument()
    expect(screen.getByLabelText('البريد الإلكتروني')).toHaveAttribute('aria-invalid', 'true')
  })

  it('confirms that the reset link was sent', async () => {
    mockApi([{ method: 'POST', url: '/auth/forgot-password', body: { message: 'إذا كان البريد الإلكتروني مسجلاً، فقد أرسلنا إليه الرابط.' } }])
    renderRoutes(routes, { path: '/forgot-password' })

    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'sara@example.com')
    await userEvent.click(screen.getByRole('button', { name: 'إرسال الرابط' }))

    expect(await screen.findByText(/فقد أرسلنا إليه الرابط/)).toBeInTheDocument()
  })

  it('resets the password with the token and email from the link', async () => {
    const requests = mockApi([{ method: 'POST', url: '/auth/reset-password', body: { message: 'تمت إعادة تعيين كلمة المرور.' } }])
    renderRoutes(routes, { path: '/reset-password?token=abc&email=sara%40example.com' })

    await userEvent.type(screen.getByLabelText('كلمة المرور الجديدة'), 'newsecret1')
    await userEvent.type(screen.getByLabelText('تأكيد كلمة المرور'), 'newsecret1')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ كلمة المرور' }))

    expect(await screen.findByText('تمت إعادة تعيين كلمة المرور.')).toBeInTheDocument()
    expect(requests[0].data).toMatchObject({ token: 'abc', email: 'sara@example.com', password: 'newsecret1' })
  })

  it('shows an expired reset token as a form error', async () => {
    mockApi([
      { method: 'POST', url: '/auth/reset-password', status: 422, body: { errors: { email: ['رمز إعادة تعيين كلمة المرور غير صالح.'] } } },
    ])
    renderRoutes(routes, { path: '/reset-password?token=old&email=sara%40example.com' })

    await userEvent.type(screen.getByLabelText('كلمة المرور الجديدة'), 'newsecret1')
    await userEvent.type(screen.getByLabelText('تأكيد كلمة المرور'), 'newsecret1')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ كلمة المرور' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('رمز إعادة تعيين كلمة المرور غير صالح.')
  })

  it('rejects a reset link without a token', () => {
    renderRoutes(routes, { path: '/reset-password' })

    expect(screen.getByText('رابط إعادة التعيين غير صالح.')).toBeInTheDocument()
  })

  it('points an unverified user to the verify email page from the banner', () => {
    renderRoutes(routes, { path: '/banner', auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    expect(screen.getByRole('link', { name: 'تأكيد البريد' })).toHaveAttribute('href', '/verify-email')
  })

  it('hides the banner for a verified user', () => {
    renderRoutes(routes, { path: '/banner', auth: makeAuth({ user: makeUser() }) })

    expect(screen.queryByRole('link', { name: 'تأكيد البريد' })).not.toBeInTheDocument()
  })

  it('opens the verify email page after logging in with an unverified email', async () => {
    const tourist = makeUser({ email_verified: false })
    mockApi([{ method: 'POST', url: '/auth/login', body: { data: tourist, token: 'token-2' } }])
    renderRoutes(routes, { path: '/login', auth: makeAuth() })

    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'sara@example.com')
    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'password')
    await userEvent.click(screen.getByRole('button', { name: 'دخول' }))

    expect(await screen.findByText('صفحة التأكيد')).toBeInTheDocument()
  })

  it('shows the registration rate-limit message from the server', async () => {
    mockApi([
      {
        method: 'POST',
        url: '/auth/register',
        status: 429,
        body: { message: 'محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.', reason: 'too_many_attempts' },
      },
    ])
    renderRoutes(routes, { path: '/register' })

    await userEvent.type(screen.getByLabelText('الاسم'), 'سارة أحمد')
    await userEvent.type(screen.getByLabelText('البريد الإلكتروني'), 'sara@example.com')
    await userEvent.type(screen.getByLabelText('كلمة المرور'), 'password1')
    await userEvent.type(screen.getByLabelText('تأكيد كلمة المرور'), 'password1')
    await userEvent.click(screen.getByRole('button', { name: 'إنشاء الحساب' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.')
  })
})
