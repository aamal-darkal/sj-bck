import type { User } from '../../features/auth/types'

/** Where each kind of user lands after login or when opening a page they cannot use. */
export function homePath(user: User): string {
  if (!user.email_verified) {
    return '/verify-email'
  }

  if (user.role === 'admin') {
    return '/admin/users'
  }

  if (user.role === 'provider') {
    return user.provider?.account_status === 'approved' ? '/provider' : '/provider/status'
  }

  return '/'
}
