import { api } from '../../../shared/api/client'
import type { Paginated } from '../../../shared/api/types'
import type { AppNotification } from '../types'

export type NotificationsPage = Paginated<AppNotification> & { unread_count: number }

export const notificationsApi = {
  async list(page: number): Promise<NotificationsPage> {
    const { data } = await api.get<NotificationsPage>('/notifications', { params: { page } })
    return data
  },
  async markRead(id: string): Promise<void> {
    await api.patch(`/notifications/${id}/read`)
  },
  async markAllRead(): Promise<void> {
    await api.post('/notifications/read-all')
  },
}
