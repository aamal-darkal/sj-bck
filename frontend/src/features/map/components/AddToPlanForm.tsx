import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useItemForm } from '../../plans/hooks/usePlans'
import type { Plan } from '../../plans/types'
import type { MapPoint } from '../types'

type AddToPlanFormProps = {
  plan: Plan
  point: MapPoint
  onAdded: () => void
}

/** The place or service is already chosen; the tourist only picks the day and the times. */
export function AddToPlanForm({ plan, point, onAdded }: AddToPlanFormProps) {
  const { form, submit, isPending } = useItemForm(plan, null, onAdded, {
    item_type: point.type === 'place' ? 'place' : 'service',
    place_id: point.type === 'place' ? String(point.id) : '',
    service_id: point.type === 'service' ? String(point.id) : '',
  })
  const { errors } = form.formState
  const itemType = useWatch({ control: form.control, name: 'item_type' })
  const days = Array.from({ length: plan.duration_days }, (_, index) => ({ value: index + 1, label: `اليوم ${index + 1}` }))
  const itemError = errors.place_id?.message ?? errors.service_id?.message

  return (
    <form onSubmit={submit} noValidate aria-label="إضافة إلى الخطة">
      <Stack gap={3}>
        <FormRootError errors={errors} />
        {itemError && <Alert tone="danger">{itemError}</Alert>}
        {point.type === 'service' && (
          <SelectField
            label="نوع الإضافة"
            options={[
              { value: 'service', label: 'خدمة' },
              { value: 'stay', label: 'إقامة' },
            ]}
            {...form.register('item_type')}
          />
        )}
        <Stack direction="row" gap={3} align="start">
          <SelectField label={itemType === 'stay' ? 'يوم الوصول' : 'اليوم'} options={days} error={errors.day_no?.message} {...form.register('day_no')} />
          {itemType === 'stay' && <SelectField label="يوم المغادرة" placeholder="اختر" options={days} error={errors.end_day_no?.message} {...form.register('end_day_no')} />}
        </Stack>
        <Stack direction="row" gap={3} align="start">
          <TextField label={itemType === 'stay' ? 'وقت الوصول' : 'من الساعة'} type="time" error={errors.start_time?.message} {...form.register('start_time')} />
          <TextField label={itemType === 'stay' ? 'وقت المغادرة' : 'إلى الساعة'} type="time" error={errors.end_time?.message} {...form.register('end_time')} />
        </Stack>
        <Button type="submit" loading={isPending}>
          إضافة إلى الخطة
        </Button>
      </Stack>
    </form>
  )
}
