import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, Card, Stack, TextAreaField } from '../../../shared/ui'
import type { ProviderProfile } from '../../auth/types'
import { useRejectProviderForm } from '../hooks/useAdminProviders'

type RejectProviderFormProps = {
  provider: ProviderProfile
  onDone: () => void
}

export function RejectProviderForm({ provider, onDone }: RejectProviderFormProps) {
  const { form, submit, isPending } = useRejectProviderForm(provider.id, onDone)
  const { errors } = form.formState

  return (
    <Card>
      <form onSubmit={submit} noValidate>
        <Stack gap={3}>
          <h2>رفض المزود: {provider.business_name}</h2>
          <FormRootError errors={errors} />
          <TextAreaField label="سبب الرفض" error={errors.review_note?.message} {...form.register('review_note')} />
          <Stack direction="row" gap={2}>
            <Button type="submit" variant="danger" loading={isPending}>
              تأكيد الرفض
            </Button>
            <Button variant="secondary" onClick={onDone}>
              إلغاء
            </Button>
          </Stack>
        </Stack>
      </form>
    </Card>
  )
}
