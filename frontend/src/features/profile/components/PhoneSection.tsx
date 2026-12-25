import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, InfoHeading, QueryState, Stack, TextField } from '../../../shared/ui'
import { usePhone, usePhoneForm } from '../hooks/useTouristProfile'

function PhoneForm({ savedValue }: { savedValue: string }) {
  const { form, submit, isPending, isSaved } = usePhoneForm(savedValue)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="بيانات الهاتف">
      <Stack>
        <FormRootError errors={errors} />
        {isSaved && <Alert tone="success">تم حفظ رقم الهاتف.</Alert>}
        <Stack direction="row" gap={3} align="end">
          <TextField
            label="رقم الهاتف"
            hideLabel
            type="tel"
            dir="ltr"
            error={errors.value?.message}
            {...form.register('value')}
          />
          <Button type="submit" loading={isPending}>
            حفظ رقم الهاتف
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}

export function PhoneSection() {
  const query = usePhone()

  return (
    <Stack gap={3}>
      <InfoHeading info="يُرسل إلى مزود الخدمة مع طلب الحجز. اتركه فارغاً لحذفه.">
        <h2>رقم الهاتف</h2>
      </InfoHeading>
      <QueryState isPending={query.isPending} error={query.error}>
        <PhoneForm savedValue={query.data?.value ?? ''} />
      </QueryState>
    </Stack>
  )
}
