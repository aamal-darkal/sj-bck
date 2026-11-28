import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect } from 'react'
import { useForm } from 'react-hook-form'
import { useLocation, useNavigate, useSearchParams } from 'react-router'
import { homePath } from '../../../app/routing/homePath'
import { isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { authApi } from '../api/authApi'
import {
  forgotPasswordSchema,
  loginSchema,
  registerTouristSchema,
  resetPasswordSchema,
  type ForgotPasswordValues,
  type LoginValues,
  type RegisterTouristValues,
  type ResetPasswordValues,
} from '../schemas'
import type { AuthResponse } from '../types'
import { useAuth } from './AuthContext'
import { authKeys } from './authKeys'

/** Starts the session from a login or sign-up response and opens the right page. */
function useSessionStart() {
  const { startSession } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const from = (location.state as { from?: string } | null)?.from

  return ({ token, data: user }: AuthResponse) => {
    startSession(token, user)
    navigate(user.email_verified && from ? from : homePath(user), { replace: true })
  }
}

export function useLoginForm() {
  const form = useForm<LoginValues>({ resolver: zodResolver(loginSchema), defaultValues: { email: '', password: '' } })
  const startSession = useSessionStart()
  const mutation = useMutation({
    mutationFn: authApi.login,
    onSuccess: startSession,
    onError: (error) => applyServerErrors(error, form.setError),
  })

  return { form, submit: form.handleSubmit((values) => mutation.mutate(values)), isPending: mutation.isPending }
}

export function useRegisterTouristForm() {
  const form = useForm<RegisterTouristValues>({
    resolver: zodResolver(registerTouristSchema),
    defaultValues: { name: '', email: '', password: '', password_confirmation: '' },
  })
  const startSession = useSessionStart()
  const mutation = useMutation({
    mutationFn: authApi.registerTourist,
    onSuccess: startSession,
    onError: (error) => applyServerErrors(error, form.setError),
  })

  return { form, submit: form.handleSubmit((values) => mutation.mutate(values)), isPending: mutation.isPending }
}

export function useForgotPasswordForm() {
  const form = useForm<ForgotPasswordValues>({ resolver: zodResolver(forgotPasswordSchema), defaultValues: { email: '' } })
  const mutation = useMutation({
    mutationFn: (values: ForgotPasswordValues) => authApi.forgotPassword(values.email),
    onError: (error) => applyServerErrors(error, form.setError),
  })

  return {
    form,
    submit: form.handleSubmit((values) => mutation.mutate(values)),
    isPending: mutation.isPending,
    sentMessage: mutation.data,
  }
}

/** Reads the token and email from the reset link the backend emails. */
export function useResetPasswordForm() {
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token') ?? ''
  const email = searchParams.get('email') ?? ''
  const form = useForm<ResetPasswordValues>({
    resolver: zodResolver(resetPasswordSchema),
    defaultValues: { password: '', password_confirmation: '' },
  })
  const mutation = useMutation({
    mutationFn: (values: ResetPasswordValues) => authApi.resetPassword({ ...values, token, email }),
    onError: (error) => {
      // An invalid or expired token is reported on "email", which this form does not show as a field.
      if (isApiError(error) && error.fieldErrors.email) {
        form.setError('root.server', { type: 'server', message: error.fieldErrors.email })
        return
      }

      applyServerErrors(error, form.setError)
    },
  })

  return {
    form,
    email,
    isLinkValid: token !== '' && email !== '',
    submit: form.handleSubmit((values) => mutation.mutate(values)),
    isPending: mutation.isPending,
    doneMessage: mutation.data,
  }
}

/** After the verification link, reload the current user (when signed in) so the account opens up. */
export function useRefreshCurrentUser() {
  const queryClient = useQueryClient()
  const isSignedIn = useAuth().user !== null

  useEffect(() => {
    if (isSignedIn) {
      void queryClient.invalidateQueries({ queryKey: authKeys.me })
    }
  }, [queryClient, isSignedIn])
}
