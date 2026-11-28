import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useAuth } from '../../auth/hooks/AuthContext'
import { notificationsApi } from '../api/notificationsApi'

const notificationsKey = ['notifications'] as const

export function useNotifications() {
  const [page, setPage] = useState(1)

  const query = useQuery({
    queryKey: [...notificationsKey, page],
    queryFn: () => notificationsApi.list(page),
    placeholderData: keepPreviousData,
  })

  return { query, goToPage: setPage }
}

/** The unread count for the header badge, re-checked every minute while the page is open. */
export function useUnreadCount() {
  const { user } = useAuth()

  const query = useQuery({
    queryKey: [...notificationsKey, 1],
    queryFn: () => notificationsApi.list(1),
    enabled: user?.email_verified === true,
    refetchInterval: 60_000,
  })

  return query.data?.unread_count ?? 0
}

function useNotificationsMutation<TVariables>(mutationFn: (variables: TVariables) => Promise<void>) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: notificationsKey }),
  })
}

export function useMarkRead() {
  return useNotificationsMutation(notificationsApi.markRead)
}

export function useMarkAllRead() {
  return useNotificationsMutation(notificationsApi.markAllRead)
}
