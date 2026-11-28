import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { errorMessage, isApiError } from '../../../shared/api/ApiError'
import type { User } from '../../auth/types'
import { adminUsersApi, type UserFilters } from '../api/adminUsersApi'

const usersKey = ['admin', 'users'] as const

const initialFilters: UserFilters = { page: 1, role: '', status: '', search: '' }

/** The users list with its filters; changing a filter goes back to the first page. A search can come from a link. */
export function useAdminUsers(initialSearch = '') {
  const [filters, setFilters] = useState<UserFilters>({ ...initialFilters, search: initialSearch })

  const query = useQuery({
    queryKey: [...usersKey, filters],
    queryFn: () => adminUsersApi.list(filters),
    placeholderData: keepPreviousData,
  })

  return {
    query,
    filters,
    applyFilters: (changes: Omit<Partial<UserFilters>, 'page'>) => setFilters((current) => ({ ...current, ...changes, page: 1 })),
    goToPage: (page: number) => setFilters((current) => ({ ...current, page })),
  }
}

export function useUpdateUserStatus() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ user, status }: { user: User; status: User['status'] }) => adminUsersApi.updateStatus(user.id, status),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: usersKey }),
  })
}

export function useUpdateUserRole() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ user, role }: { user: User; role: 'admin' | 'tourist' }) => adminUsersApi.updateRole(user.id, role),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: usersKey }),
  })
}

/** A refused role change explains itself on the "role" field (422) or in the message (403). */
export function roleChangeError(error: unknown): string {
  return (isApiError(error) && error.fieldErrors.role) || errorMessage(error)
}
