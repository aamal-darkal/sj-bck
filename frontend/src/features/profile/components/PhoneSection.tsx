import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, QueryState, Stack, TextField } from '../../../shared/ui'
import { usePhone, usePhoneForm } from '../hooks/useTouristProfile'

function PhoneForm({ savedValue }: { savedValue: string }) {
  const { form, submit, isPending, isSaved } = usePhoneForm(savedValue)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="بيانات الهاتف">
      <Stack>
        <FormRootError errors={errors} />
        {isSaved && <Alert tone="success">تم حفظ رقم الهاتف.</Alert>}
        <TextField
          label="رقم الهاتف"
          type="tel"
          dir="ltr"
          hint="يُرسل إلى مزود الخدمة مع طلب الحجز. اتركه فارغاً لحذفه."
          error={errors.value?.message}
          {...form.register('value')}
        />
        <div>
          <Button type="submit" loading={isPending}>
            حفظ رقم الهاتف
          </Button>
        </div>
      </Stack>
    </form>
  )
}

export function PhoneSection() {
  const query = usePhone()

  return (
    <Stack>
      <h2>رقم الهاتف</h2>
      <QueryState isPending={query.isPending} error={query.error}>
        <PhoneForm savedValue={query.data?.value ?? ''} />
      </QueryState>
    </Stack>
  )
}
