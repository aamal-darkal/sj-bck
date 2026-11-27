import { Link } from 'react-router'
import { Alert, Page, Stack } from '../../../shared/ui'
import { useRefreshCurrentUser } from '../hooks/useAuthForms'

export function EmailVerifiedPage() {
  useRefreshCurrentUser()

  return (
    <Page title="تأكيد البريد الإلكتروني" narrow>
      <Stack>
        <Alert tone="success">تم تأكيد بريدك الإلكتروني.</Alert>
        <Link to="/">المتابعة</Link>
      </Stack>
    </Page>
  )
}
