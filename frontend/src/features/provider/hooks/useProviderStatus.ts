import { useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useAuth } from '../../auth/hooks/AuthContext'
import { authKeys } from '../../auth/hooks/authKeys'

/** The signed-in provider's review status, with a way to re-check it after the admin decides. */
export function useProviderStatus() {
  const { user } = useAuth()
  const queryClient = useQueryClient()
  const [isRefreshing, setIsRefreshing] = useState(false)

  const refresh = async () => {
    setIsRefreshing(true)
    await queryClient.invalidateQueries({ queryKey: authKeys.me })
    setIsRefreshing(false)
  }

  return { profile: user?.provider ?? null, refresh, isRefreshing }
}
