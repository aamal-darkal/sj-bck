import { FormRootError } from '../../../shared/forms/FormRootError'
import { CheckboxField, Stack, TextField } from '../../../shared/ui'
import type { ComplaintReason, Interest, TransportMode } from '../../catalog/types'
import { useComplaintReasonForm, useInterestForm, useTransportModeForm } from '../hooks/useAdminCatalog'
import { FormActions } from './FormActions'

type FormProps<T> = {
  item: T | null
  onDone: () => void
}

export function InterestForm({ item, onDone }: FormProps<Interest>) {
  const { form, submit, isPending } = useInterestForm(item, onDone)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{item ? 'تعديل الاهتمام' : 'إضافة اهتمام'}</h2>
        <FormRootError errors={errors} />
        <TextField label="الاسم المختصر" error={errors.short_name?.message} {...form.register('short_name')} />
        <TextField
          label="نص السؤال"
          hint="سؤال يُجاب عنه بنعم أو لا."
          error={errors.question_text?.message}
          {...form.register('question_text')}
        />
        <CheckboxField label="مفعّل" {...form.register('is_active')} />
        <FormActions isEditing={item !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}

export function TransportModeForm({ item, onDone }: FormProps<TransportMode>) {
  const { form, submit, isPending } = useTransportModeForm(item, onDone)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{item ? 'تعديل نمط التنقل' : 'إضافة نمط تنقل'}</h2>
        <FormRootError errors={errors} />
        <TextField label="الاسم" error={errors.name?.message} {...form.register('name')} />
        <TextField label="سعر الكيلومتر للمركبة الواحدة (دولار)" inputMode="decimal" error={errors.price_per_km?.message} {...form.register('price_per_km')} />
        <TextField label="السعة (عدد الركاب في المركبة)" inputMode="numeric" error={errors.capacity?.message} {...form.register('capacity')} />
        <FormActions isEditing={item !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}

export function ComplaintReasonForm({ item, onDone }: FormProps<ComplaintReason>) {
  const { form, submit, isPending } = useComplaintReasonForm(item, onDone)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{item ? 'تعديل سبب الشكوى' : 'إضافة سبب شكوى'}</h2>
        <FormRootError errors={errors} />
        <TextField label="السبب" error={errors.label?.message} {...form.register('label')} />
        <FormActions isEditing={item !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}
