import { NavLink } from 'react-router'
import { Badge } from '../../../shared/ui'
import { useUnreadCount } from '../hooks/useNotifications'

export function NotificationBell({ className }: { className?: string }) {
  const unread = useUnreadCount()

  return (
    <NavLink to="/notifications" className={className} aria-label={unread > 0 ? `الإشعارات، ${unread} غير مقروءة` : 'الإشعارات'}>
      الإشعارات {unread > 0 && <Badge>{unread}</Badge>}
    </NavLink>
  )
}
