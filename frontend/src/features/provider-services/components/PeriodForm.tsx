import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { SelectField, Stack, TextField } from '../../../shared/ui'
import { FormActions } from '../../admin-catalog/components/FormActions'
import { usePeriodForm } from '../hooks/usePeriods'
import { scheduleTypeLabels, scheduleTypes } from '../periodSchema'
import { periodKindLabels, weekdayLabels, type ServicePeriod } from '../types'

type PeriodFormProps = {
  serviceId: number
  period: ServicePeriod | null
  onDone: () => void
}

export function PeriodForm({ serviceId, period, onDone }: PeriodFormProps) {
  const { form, submit, isPending } = usePeriodForm(serviceId, period, onDone)
  const { errors } = form.formState
  const schedule = useWatch({ control: form.control, name: 'schedule' })

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h3>{period ? 'تعديل الفترة' : 'إضافة فترة'}</h3>
        <FormRootError errors={errors} />
        <Stack direction="row" gap={3} align="start">
          <SelectField
            label="نوع الفترة"
            options={Object.entries(periodKindLabels).map(([value, label]) => ({ value, label }))}
            error={errors.kind?.message}
            {...form.register('kind')}
          />
          <SelectField
            label="التكرار"
            options={scheduleTypes.map((type) => ({ value: type, label: scheduleTypeLabels[type] }))}
            {...form.register('schedule')}
          />
          {schedule !== 'dated' && (
            <SelectField
              label="اليوم"
              placeholder="اختر اليوم"
              options={weekdayLabels.map((label, day) => ({ value: day, label }))}
              error={errors.day_of_week?.message}
              {...form.register('day_of_week')}
            />
          )}
        </Stack>
        {schedule !== 'weekly' && (
          <Stack direction="row" gap={3} align="start">
            <TextField label="من تاريخ" type="date" error={errors.start_date?.message} {...form.register('start_date')} />
            <TextField label="إلى تاريخ" type="date" error={errors.end_date?.message} {...form.register('end_date')} />
          </Stack>
        )}
        <Stack direction="row" gap={3} align="start">
          <TextField label="من الساعة" type="time" error={errors.start_time?.message} {...form.register('start_time')} />
          <TextField label="إلى الساعة" type="time" error={errors.end_time?.message} {...form.register('end_time')} />
        </Stack>
        <TextField label="ملاحظة (اختياري)" error={errors.note?.message} {...form.register('note')} />
        <FormActions isEditing={period !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}
