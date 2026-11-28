import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { useNavigate } from 'react-router'
import { homePath } from '../../../app/routing/homePath'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { authApi } from '../api/authApi'
import { changeEmailSchema, type ChangeEmailValues } from '../schemas'
import type { User } from '../types'
import { authKeys } from './authKeys'

/** The rate-limit answer carries its own Arabic message (one link a minute, six an hour). */
export function verificationErrorMessage(error: unknown): string {
  if (isApiError(error) && error.status === 429) {
    const data = error.data as { message?: string; reason?: string } | null

    if (data?.reason === 'verification_throttled' && data.message) {
      return data.message
    }
  }

  return errorMessage(error)
}

/** Resend the link, or check with the server whether the email was verified meanwhile. */
export function useVerifyEmail() {
  const queryClient = useQueryClient()
  const resend = useMutation({ mutationFn: authApi.resendVerification })
  const navigate = useNavigate()
  const check = useMutation({
    mutationFn: () => queryClient.fetchQuery({ queryKey: authKeys.me, queryFn: authApi.me, staleTime: 0 }),
    onSuccess: (user) => {
      if (user.email_verified) {
        navigate(homePath(user), { replace: true })
      }
    },
  })

  return {
    resend,
    check,
    isStillUnverified: check.isSuccess && !check.data.email_verified,
  }
}

/** Correct a mistyped email while it is unverified; the new address gets a fresh link. */
export function useChangeEmailForm(onChanged: () => void) {
  const queryClient = useQueryClient()
  const form = useForm<ChangeEmailValues>({ resolver: zodResolver(changeEmailSchema), defaultValues: { email: '' } })
  const mutation = useMutation({
    mutationFn: (values: ChangeEmailValues) => authApi.updateEmail(values.email),
    onSuccess: ({ data: user }) => {
      queryClient.setQueryData<User>(authKeys.me, user)
      form.reset()
      onChanged()
    },
    onError: (error) => {
      if (isApiError(error) && error.status === 429) {
        form.setError('root.server', { type: 'server', message: verificationErrorMessage(error) })
        return
      }

      applyServerErrors(error, form.setError)
    },
  })

  return {
    form,
    submit: form.handleSubmit((values) => mutation.mutate(values)),
    isPending: mutation.isPending,
    changedMessage: mutation.data?.message,
  }
}
