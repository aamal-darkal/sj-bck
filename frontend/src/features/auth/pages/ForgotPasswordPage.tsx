import { Link } from 'react-router'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, Page, Stack, TextField } from '../../../shared/ui'
import { useForgotPasswordForm } from '../hooks/useAuthForms'

export function ForgotPasswordPage() {
  const { form, submit, isPending, sentMessage } = useForgotPasswordForm()
  const { errors } = form.formState

  return (
    <Page title="استعادة كلمة المرور" subtitle="أدخل بريدك الإلكتروني ونرسل لك رابط إعادة التعيين." narrow>
      <Card>
        {sentMessage ? (
          <Stack>
            <Alert tone="success">{sentMessage}</Alert>
            <Link to="/login">العودة إلى تسجيل الدخول</Link>
          </Stack>
        ) : (
          <form onSubmit={submit} noValidate>
            <Stack>
              <p>أدخل بريدك الإلكتروني وسنرسل إليك رابطاً لإعادة تعيين كلمة المرور.</p>
              <FormRootError errors={errors} />
              <TextField label="البريد الإلكتروني" type="email" autoComplete="email" error={errors.email?.message} {...form.register('email')} />
              <Button type="submit" loading={isPending}>
                إرسال الرابط
              </Button>
            </Stack>
          </form>
        )}
      </Card>
    </Page>
  )
}
