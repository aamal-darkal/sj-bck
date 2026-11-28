import { Navigate } from 'react-router'
import { homePath } from '../../../app/routing/homePath'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Card, Page, Stack } from '../../../shared/ui'
import { useAuth } from '../hooks/AuthContext'
import { useLogout } from '../hooks/useLogout'
import { useVerifyEmail, verificationErrorMessage } from '../hooks/useVerifyEmail'

export function VerifyEmailPage() {
  const { user } = useAuth()
  const logout = useLogout()
  const { resend, check, isStillUnverified } = useVerifyEmail()

  if (!user) {
    return null
  }

  if (user.email_verified) {
    return <Navigate to={homePath(user)} replace />
  }

  return (
    <Page title="تأكيد البريد الإلكتروني" narrow>
      <Card>
        <Stack>
          <p>
            أرسلنا رابط التأكيد إلى <bdi>{user.email}</bdi>. افتح الرابط من بريدك لتفعيل حسابك، ثم عُد إلى هنا.
          </p>
          <p>لا يمكنك استخدام حسابك في المنصة قبل تأكيد بريدك الإلكتروني.</p>
          {isStillUnverified && <Alert tone="warning">لم يُؤكَّد بريدك بعد. افتح الرابط المرسل إليك، أو اطلب رابطاً جديداً.</Alert>}
          {check.isError && <Alert tone="danger">{errorMessage(check.error)}</Alert>}
          {resend.isSuccess && <Alert tone="success">{resend.data}</Alert>}
          {resend.isError && <Alert tone="danger">{verificationErrorMessage(resend.error)}</Alert>}
          <Stack direction="row" gap={3}>
            <Button loading={check.isPending} onClick={() => check.mutate()}>
              تحققت، متابعة
            </Button>
            <Button variant="secondary" loading={resend.isPending} onClick={() => resend.mutate()}>
              إعادة إرسال الرابط
            </Button>
            <Button variant="secondary" loading={logout.isPending} onClick={() => logout.mutate()}>
              تسجيل الخروج
            </Button>
          </Stack>
        </Stack>
      </Card>
    </Page>
  )
}
