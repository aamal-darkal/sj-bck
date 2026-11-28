import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import { onEmailUnverified, onUnauthorized } from '../../../shared/api/client'
import { tokenStorage } from '../../../shared/api/tokenStorage'
import { authApi } from '../api/authApi'
import type { User } from '../types'
import { AuthContext, type AuthContextValue } from './AuthContext'
import { authKeys } from './authKeys'

/** Holds the session: the stored token and the current user loaded from /auth/me. */
export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()
  const [token, setToken] = useState<string | null>(() => tokenStorage.get())

  const meQuery = useQuery({
    queryKey: authKeys.me,
    queryFn: authApi.me,
    enabled: token !== null,
    staleTime: Infinity,
  })

  const endSession = useCallback(() => {
    tokenStorage.clear()
    setToken(null)
    queryClient.clear()
  }, [queryClient])

  const startSession = useCallback(
    (newToken: string, user: User) => {
      tokenStorage.set(newToken)
      queryClient.setQueryData(authKeys.me, user)
      setToken(newToken)
    },
    [queryClient],
  )

  /** The 403 already says the email is unverified, so the cached user is updated without asking the server again. */
  const markEmailUnverified = useCallback(() => {
    queryClient.setQueryData<User>(authKeys.me, (current) =>
      current && current.email_verified ? { ...current, email_verified: false } : current,
    )
  }, [queryClient])

  useEffect(() => {
    onUnauthorized(endSession)
    onEmailUnverified(markEmailUnverified)
  }, [endSession, markEmailUnverified])

  const value = useMemo<AuthContextValue>(
    () => ({
      user: token ? (meQuery.data ?? null) : null,
      isLoading: token !== null && meQuery.isPending,
      startSession,
      endSession,
    }),
    [token, meQuery.data, meQuery.isPending, startSession, endSession],
  )

  return <AuthContext value={value}>{children}</AuthContext>
}
