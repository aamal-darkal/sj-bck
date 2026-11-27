import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useIntegrationForm } from '../hooks/useIntegration'
import { cancelMethods, statusMethods, type Integration } from '../types'

const options = (values: readonly string[]) => values.map((value) => ({ value, label: value }))

type IntegrationFormProps = {
  integration: Integration | null
  onSaved: (warning: string | null) => void
}

export function IntegrationForm({ integration, onSaved }: IntegrationFormProps) {
  const { form, submit, isPending } = useIntegrationForm(integration, onSaved)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="إعدادات ربط الحجز">
      <Stack gap={3}>
        <FormRootError errors={errors} />
        <TextField
          label="العنوان الأساسي"
          dir="ltr"
          placeholder="https://booking.example.com"
          hint="عنوان نظام الحجز لديك؛ تُضاف إليه المسارات أدناه."
          error={errors.base_url?.message}
          {...form.register('base_url')}
        />
        <Stack direction="row" gap={3} align="start">
          <TextField label="مسار الاستعلام عن الحالة" dir="ltr" hint="ضع {reference} مكان رقم الحجز." error={errors.status_path?.message} {...form.register('status_path')} />
          <SelectField label="طريقة الاستعلام" options={options(statusMethods)} {...form.register('status_method')} />
        </Stack>
        <Stack direction="row" gap={3} align="start">
          <TextField label="مسار الإلغاء (اختياري)" dir="ltr" hint="اتركه فارغاً إن كان الإلغاء لا يتم عبر المنصة." error={errors.cancel_path?.message} {...form.register('cancel_path')} />
          <SelectField label="طريقة الإلغاء" options={options(cancelMethods)} {...form.register('cancel_method')} />
        </Stack>
        <TextField
          label="رمز المصادقة"
          type="password"
          autoComplete="off"
          dir="ltr"
          hint={integration?.has_token ? 'محفوظ. اتركه فارغاً للإبقاء عليه، أو أدخل رمزاً جديداً لاستبداله.' : 'يُرسل في ترويسة Authorization: Bearer، ويُحفظ مشفّراً ولا يُعرض مجدداً.'}
          error={errors.auth_token?.message}
          {...form.register('auth_token')}
        />
        <Button type="submit" loading={isPending}>
          حفظ
        </Button>
      </Stack>
    </form>
  )
}
