import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { homePath } from '../../../app/routing/homePath'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import { authApi } from '../api/authApi'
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
