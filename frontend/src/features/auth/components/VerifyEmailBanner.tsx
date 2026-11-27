import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, Button, Stack } from '../../../shared/ui'
import { useAuth } from '../hooks/AuthContext'
import { useResendVerification } from '../hooks/useAuthForms'

export function VerifyEmailBanner() {
  const { user } = useAuth()
  const resend = useResendVerification()

  if (!user || user.email_verified) {
    return null
  }

  return (
    <Alert tone="warning">
      <Stack direction="row" gap={3} align="center">
        <span>{resend.data ?? 'يرجى تأكيد بريدك الإلكتروني من الرابط المرسل إليك.'}</span>
        {resend.isError && <span>{errorMessage(resend.error)}</span>}
        {!resend.isSuccess && (
          <Button variant="secondary" loading={resend.isPending} onClick={() => resend.mutate()}>
            إعادة إرسال الرابط
          </Button>
        )}
      </Stack>
    </Alert>
  )
}
