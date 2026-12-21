import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Badge, Button, Card, Page, Pagination, QueryState, Stack } from '../../../shared/ui'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { useMarkAllRead, useMarkRead, useNotifications } from '../hooks/useNotifications'

export function NotificationsPage() {
  const { query, goToPage } = useNotifications()
  const markRead = useMarkRead()
  const markAllRead = useMarkAllRead()
  const notifications = query.data?.data ?? []
  const unread = query.data?.unread_count ?? 0

  return (
    <Page
      title="الإشعارات"
      subtitle={unread > 0 ? `لديك ${unread} إشعارات غير مقروءة` : undefined}
      actions={
        unread > 0 && (
          <Button variant="secondary" loading={markAllRead.isPending} onClick={() => markAllRead.mutate()}>
            تعليم الكل كمقروء
          </Button>
        )
      }
    >
      {(markRead.isError || markAllRead.isError) && <Alert tone="danger">{errorMessage(markRead.error ?? markAllRead.error)}</Alert>}
      <QueryState isPending={query.isPending} error={query.error} isEmpty={notifications.length === 0} emptyMessage="لا توجد إشعارات.">
        <Stack gap={3}>
          {notifications.map((notification) => (
            <Card key={notification.id} highlighted={notification.read_at === null}>
              <Stack gap={2} align="start">
                <Stack direction="row" gap={2} align="center">
                  {notification.read_at === null && <Badge tone="warning">جديد</Badge>}
                  <time dateTime={notification.created_at}>{formatDateTime(notification.created_at)}</time>
                </Stack>
                <p>{notification.details.message}</p>
                {notification.read_at === null && (
                  <Button
                    variant="secondary"
                    loading={markRead.isPending && markRead.variables === notification.id}
                    onClick={() => markRead.mutate(notification.id)}
                  >
                    تعليم كمقروء
                  </Button>
                )}
              </Stack>
            </Card>
          ))}
        </Stack>
        {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
      </QueryState>
    </Page>
  )
}
