import { Link, useLocation } from 'react-router'
import { Alert } from '../../../shared/ui'
import { useAuth } from '../hooks/AuthContext'

/** Shown on public pages to a signed-in user whose email is not verified yet. */
export function VerifyEmailBanner() {
  const { user } = useAuth()
  const { pathname } = useLocation()

  if (!user || user.email_verified || pathname === '/verify-email') {
    return null
  }

  return (
    <Alert tone="warning">
      لم يُؤكَّد بريدك الإلكتروني بعد، ولا يمكنك استخدام حسابك قبل تأكيده. <Link to="/verify-email">تأكيد البريد</Link>
    </Alert>
  )
}
