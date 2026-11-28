import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '../../features/auth/hooks/AuthContext'
import type { Role } from '../../features/auth/types'
import { homePath } from './homePath'

function Loading() {
  return <p role="status">جارٍ التحميل…</p>
}

/** Pages for visitors only (login, sign-up); signed-in users go to their home page. */
export function RequireGuest() {
  const { user, isLoading } = useAuth()

  if (isLoading) {
    return <Loading />
  }

  return user ? <Navigate to={homePath(user)} replace /> : <Outlet />
}

/** Pages for signed-in users with a verified email; with roles, only for those roles. */
export function RequireAuth({ roles, allowUnverified = false }: { roles?: Role[]; allowUnverified?: boolean }) {
  const { user, isLoading } = useAuth()
  const location = useLocation()

  if (isLoading) {
    return <Loading />
  }

  if (!user) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />
  }

  if (!allowUnverified && !user.email_verified) {
    return <Navigate to="/verify-email" replace />
  }

  if (roles && !roles.includes(user.role)) {
    return <Navigate to={homePath(user)} replace />
  }

  return <Outlet />
}

/** Provider features stay locked until an admin approves the account. */
export function RequireApprovedProvider() {
  const { user } = useAuth()

  if (user?.provider?.account_status !== 'approved') {
    return <Navigate to="/provider/status" replace />
  }

  return <Outlet />
}
