import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useTransportModes } from '../../catalog/hooks/useCatalog'
import { tripTypeLabels } from '../../catalog/types'
import { usePlanForm } from '../hooks/usePlans'
import type { Plan } from '../types'

type PlanFormProps = {
  plan: Plan | null
  onSaved: (plan: Plan) => void
}

export function PlanForm({ plan, onSaved }: PlanFormProps) {
  const transportModes = useTransportModes()
  const { form, submit, isPending } = usePlanForm(plan, onSaved)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <FormRootError errors={errors} />
        <TextField label="عنوان الخطة" error={errors.title?.message} {...form.register('title')} />
        <Stack direction="row" gap={3} align="start">
          <SelectField
            label="نوع الرحلة"
            options={Object.entries(tripTypeLabels).map(([value, label]) => ({ value, label }))}
            error={errors.trip_type?.message}
            {...form.register('trip_type')}
          />
          <TextField label="تاريخ البداية" type="date" error={errors.start_date?.message} {...form.register('start_date')} />
          <TextField label="عدد الأيام" type="number" min={1} max={30} error={errors.duration_days?.message} {...form.register('duration_days')} />
          <TextField label="عدد المسافرين" type="number" min={1} max={50} error={errors.travellers?.message} {...form.register('travellers')} />
        </Stack>
        <Stack direction="row" gap={3} align="start">
          <TextField label="الميزانية (دولار، اختياري)" inputMode="decimal" error={errors.budget?.message} {...form.register('budget')} />
          <SelectField
            label="نمط التنقل"
            placeholder="بدون تقدير للتنقل"
            options={(transportModes.data ?? []).map((mode) => ({ value: mode.id, label: `${mode.name} (${mode.price_per_km} $/كم)` }))}
            {...form.register('transport_mode_id')}
          />
        </Stack>
        <fieldset>
          <legend>نقطة البداية (اختياري)</legend>
          <Stack direction="row" gap={3} align="start">
            <TextField label="خط العرض" dir="ltr" inputMode="decimal" error={errors.start_latitude?.message} {...form.register('start_latitude')} />
            <TextField label="خط الطول" dir="ltr" inputMode="decimal" error={errors.start_longitude?.message} {...form.register('start_longitude')} />
          </Stack>
        </fieldset>
        <Button type="submit" loading={isPending}>
          {plan ? 'حفظ بيانات الخطة' : 'إنشاء الخطة'}
        </Button>
      </Stack>
    </form>
  )
}
