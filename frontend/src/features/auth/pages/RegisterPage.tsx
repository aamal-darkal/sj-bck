import { Link } from 'react-router'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, Card, Page, Stack } from '../../../shared/ui'
import { AccountFields } from '../components/AccountFields'
import { useRegisterTouristForm } from '../hooks/useAuthForms'

export function RegisterPage() {
  const { form, submit, isPending } = useRegisterTouristForm()
  const { errors } = form.formState

  return (
    <Page title="إنشاء حساب سائح" subtitle="دقيقة واحدة وتبدأ التخطيط لرحلتك." narrow>
      <Card>
        <form onSubmit={submit} noValidate>
          <Stack>
            <FormRootError errors={errors} />
            <AccountFields register={form.register} errors={errors} />
            <Button type="submit" loading={isPending}>
              إنشاء الحساب
            </Button>
            <p>
              لديك حساب؟ <Link to="/login">تسجيل الدخول</Link>
            </p>
          </Stack>
        </form>
      </Card>
    </Page>
  )
}
