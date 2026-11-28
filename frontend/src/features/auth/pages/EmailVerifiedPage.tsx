import { Link, useSearchParams } from 'react-router'
import { homePath } from '../../../app/routing/homePath'
import { Alert, Page, Stack } from '../../../shared/ui'
import { useAuth } from '../hooks/AuthContext'
import { useRefreshCurrentUser } from '../hooks/useAuthForms'

type LinkResult = 'success' | 'already' | 'invalid'

const results: Record<LinkResult, { tone: 'success' | 'info' | 'danger'; message: string }> = {
  success: { tone: 'success', message: 'تم تأكيد بريدك الإلكتروني.' },
  already: { tone: 'info', message: 'بريدك الإلكتروني مؤكد مسبقاً.' },
  invalid: { tone: 'danger', message: 'رابط التأكيد غير صالح أو انتهت صلاحيته.' },
}

function readResult(status: string | null): LinkResult {
  return status === 'success' || status === 'already' ? status : 'invalid'
}

/** The backend redirects here from the emailed link with ?status=success|already|invalid. */
export function EmailVerifiedPage() {
  const { user } = useAuth()
  const result = readResult(useSearchParams()[0].get('status'))
  useRefreshCurrentUser()

  return (
    <Page title="تأكيد البريد الإلكتروني" narrow>
      <Stack>
        <Alert tone={results[result].tone}>{results[result].message}</Alert>
        {result === 'invalid' && user && !user.email_verified && <Link to="/verify-email">اطلب رابطاً جديداً</Link>}
        {result === 'invalid' && !user && <p>سجّل الدخول لتطلب رابطاً جديداً.</p>}
        {user ? <Link to={homePath(user)}>المتابعة</Link> : <Link to="/login">تسجيل الدخول</Link>}
      </Stack>
    </Page>
  )
}
