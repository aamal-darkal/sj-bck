import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useCommitmentForm } from '../hooks/usePlans'
import { commitmentKindLabels, type CommitmentKind, type Plan, type PlanCommitment } from '../types'

type CommitmentFormProps = {
  plan: Plan
  commitment: PlanCommitment | null
  onDone: () => void
}

export function CommitmentForm({ plan, commitment, onDone }: CommitmentFormProps) {
  const { form, submit, isPending } = useCommitmentForm(plan, commitment, onDone)
  const { errors } = form.formState
  const days = Array.from({ length: plan.duration_days }, (_, index) => ({ value: index + 1, label: `اليوم ${index + 1}` }))
  const kinds = (Object.keys(commitmentKindLabels) as CommitmentKind[]).map((kind) => ({ value: kind, label: commitmentKindLabels[kind] }))

  return (
    <form onSubmit={submit} noValidate aria-label={commitment ? 'تعديل موعد' : 'إضافة موعد'}>
      <Stack gap={3}>
        <h3>{commitment ? 'تعديل الموعد' : 'إضافة موعد'}</h3>
        <FormRootError errors={errors} />
        <Stack direction="row" gap={3} align="start">
          <TextField label="عنوان الموعد" error={errors.title?.message} {...form.register('title')} />
          <SelectField label="نوع الموعد" options={kinds} {...form.register('kind')} />
          <SelectField label="يوم الموعد" options={days} error={errors.day_no?.message} {...form.register('day_no')} />
        </Stack>
        <Stack direction="row" gap={3} align="start">
          <TextField label="يبدأ" type="time" error={errors.start_time?.message} {...form.register('start_time')} />
          <TextField label="ينتهي" type="time" error={errors.end_time?.message} {...form.register('end_time')} />
        </Stack>
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            {commitment ? 'حفظ الموعد' : 'إضافة الموعد'}
          </Button>
          {commitment && (
            <Button variant="secondary" onClick={onDone}>
              إلغاء
            </Button>
          )}
        </Stack>
      </Stack>
    </form>
  )
}
