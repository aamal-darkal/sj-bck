import { Link } from 'react-router'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, Card, Page, Stack, TextField } from '../../../shared/ui'
import { useLoginForm } from '../hooks/useAuthForms'

export function LoginPage() {
  const { form, submit, isPending } = useLoginForm()
  const { errors } = form.formState

  return (
    <Page title="مرحباً بعودتك" subtitle="سجّل الدخول لمتابعة رحلاتك وحجوزاتك." narrow>
      <Card>
        <form onSubmit={submit} noValidate>
          <Stack>
            <FormRootError errors={errors} />
            <TextField label="البريد الإلكتروني" type="email" autoComplete="email" error={errors.email?.message} {...form.register('email')} />
            <TextField
              label="كلمة المرور"
              type="password"
              autoComplete="current-password"
              error={errors.password?.message}
              {...form.register('password')}
            />
            <Button type="submit" loading={isPending}>
              دخول
            </Button>
            <Link to="/forgot-password">نسيت كلمة المرور؟</Link>
            <p>
              ليس لديك حساب؟ <Link to="/register">إنشاء حساب سائح</Link> أو <Link to="/provider/register">تسجيل مزود خدمة</Link>
            </p>
          </Stack>
        </form>
      </Card>
    </Page>
  )
}
