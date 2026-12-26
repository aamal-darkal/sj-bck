import type { ReactNode } from 'react'
import { NavLink } from 'react-router'
import { useUnreadCount } from '../hooks/useNotifications'
import styles from './NotificationBell.module.css'

/** A bell with the number of unread notifications, leading to the notifications page. */
export function NotificationBell({ className = '', icon }: { className?: string; icon: ReactNode }) {
  const unread = useUnreadCount()
  const label = unread > 0 ? `إشعارات جديدة: ${unread}` : 'لا إشعارات جديدة'

  return (
    <NavLink to="/notifications" className={`${styles.bell} ${className}`} aria-label={label} title={label}>
      {icon}
      {unread > 0 && <span className={styles.count}>{unread > 99 ? '99+' : unread}</span>}
    </NavLink>
  )
}
