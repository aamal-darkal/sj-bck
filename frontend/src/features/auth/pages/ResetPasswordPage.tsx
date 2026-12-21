import { Link } from 'react-router'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, Page, Stack, TextField } from '../../../shared/ui'
import { useResetPasswordForm } from '../hooks/useAuthForms'

export function ResetPasswordPage() {
  const { form, email, isLinkValid, submit, isPending, doneMessage } = useResetPasswordForm()
  const { errors } = form.formState

  if (!isLinkValid) {
    return (
      <Page title="إعادة تعيين كلمة المرور" narrow>
        <Alert tone="danger">رابط إعادة التعيين غير صالح.</Alert>
        <Link to="/forgot-password">طلب رابط جديد</Link>
      </Page>
    )
  }

  return (
    <Page title="إعادة تعيين كلمة المرور" subtitle="اختر كلمة مرور جديدة لحسابك." narrow>
      <Card>
        {doneMessage ? (
          <Stack>
            <Alert tone="success">{doneMessage}</Alert>
            <Link to="/login">تسجيل الدخول</Link>
          </Stack>
        ) : (
          <form onSubmit={submit} noValidate>
            <Stack>
              <p>الحساب: {email}</p>
              <FormRootError errors={errors} />
              <TextField
                label="كلمة المرور الجديدة"
                type="password"
                autoComplete="new-password"
                error={errors.password?.message}
                {...form.register('password')}
              />
              <TextField
                label="تأكيد كلمة المرور"
                type="password"
                autoComplete="new-password"
                error={errors.password_confirmation?.message}
                {...form.register('password_confirmation')}
              />
              <Button type="submit" loading={isPending}>
                حفظ كلمة المرور
              </Button>
            </Stack>
          </form>
        )}
      </Card>
    </Page>
  )
}
