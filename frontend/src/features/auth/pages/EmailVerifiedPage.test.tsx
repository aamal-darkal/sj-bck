import { screen } from '@testing-library/react'
import type { RouteObject } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { createTestQueryClient, makeAuth, makeUser, renderRoutes } from '../../../test/render'
import { authKeys } from '../hooks/authKeys'
import { EmailVerifiedPage } from './EmailVerifiedPage'

const routes: RouteObject[] = [{ path: '/email-verified', element: <EmailVerifiedPage /> }]

describe('email verified page', () => {
  it('confirms a verified email and refreshes the signed-in user', () => {
    const queryClient = createTestQueryClient()
    const invalidate = vi.spyOn(queryClient, 'invalidateQueries')
    renderRoutes(routes, { path: '/email-verified?status=success', auth: makeAuth({ user: makeUser() }), queryClient })

    expect(screen.getByText('تم تأكيد بريدك الإلكتروني.')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'المتابعة' })).toHaveAttribute('href', '/')
    expect(invalidate).toHaveBeenCalledWith({ queryKey: authKeys.me })
  })

  it('tells a guest the email was already verified without refreshing anything', () => {
    const queryClient = createTestQueryClient()
    const invalidate = vi.spyOn(queryClient, 'invalidateQueries')
    renderRoutes(routes, { path: '/email-verified?status=already', queryClient })

    expect(screen.getByText('بريدك الإلكتروني مؤكد مسبقاً.')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'تسجيل الدخول' })).toHaveAttribute('href', '/login')
    expect(invalidate).not.toHaveBeenCalled()
  })

  it('offers a new link to a signed-in unverified user after an invalid link', () => {
    renderRoutes(routes, { path: '/email-verified?status=invalid', auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    expect(screen.getByRole('alert')).toHaveTextContent('رابط التأكيد غير صالح أو انتهت صلاحيته.')
    expect(screen.getByRole('link', { name: 'اطلب رابطاً جديداً' })).toHaveAttribute('href', '/verify-email')
  })

  it('treats a missing or unknown status as an invalid link', () => {
    renderRoutes(routes, { path: '/email-verified?status=whatever' })

    expect(screen.getByRole('alert')).toHaveTextContent('رابط التأكيد غير صالح أو انتهت صلاحيته.')
    expect(screen.getByText('سجّل الدخول لتطلب رابطاً جديداً.')).toBeInTheDocument()
  })
})
