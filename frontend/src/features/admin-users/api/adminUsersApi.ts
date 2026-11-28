import { api } from '../../../shared/api/client'
import type { Paginated, Resource } from '../../../shared/api/types'
import type { Role, User } from '../../auth/types'

export type UserFilters = {
  page: number
  role: Role | ''
  status: User['status'] | ''
  search: string
}

export const adminUsersApi = {
  async list({ page, role, status, search }: UserFilters): Promise<Paginated<User>> {
    const { data } = await api.get<Paginated<User>>('/admin/users', {
      params: { page, role: role || undefined, status: status || undefined, search: search || undefined },
    })
    return data
  },
  /** Main admin only: promote a tourist (admin) or return an admin to tourist. */
  async updateRole(userId: number, role: 'admin' | 'tourist'): Promise<User> {
    const { data } = await api.patch<Resource<User>>(`/admin/users/${userId}/role`, { role })
    return data.data
  },
  async updateStatus(userId: number, status: User['status']): Promise<User> {
    const { data } = await api.patch<Resource<User>>(`/admin/users/${userId}/status`, { status })
    return data.data
  },
}
