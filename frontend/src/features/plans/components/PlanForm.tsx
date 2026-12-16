import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useTransportModes } from '../../catalog/hooks/useCatalog'
import { tripTypeLabels } from '../../catalog/types'
import { PointField } from '../../map/components/PointField'
import { PlanInterests } from '../../profile/components/PlanInterests'
import { useInterestDraft } from '../../profile/hooks/useTouristProfile'
import { usePlanForm } from '../hooks/usePlans'
import { startPointOf, startPointValues } from '../schemas'
import type { Plan } from '../types'

type PlanFormProps = {
  plan: Plan | null
  onSaved: (plan: Plan) => void
}

export function PlanForm({ plan, onSaved }: PlanFormProps) {
  const transportModes = useTransportModes()
  const interests = useInterestDraft(!plan)
  const { form, submit, isPending } = usePlanForm(plan, onSaved, interests.save)
  const { errors } = form.formState
  const [startLatitude, startLongitude] = useWatch({ control: form.control, name: ['start_latitude', 'start_longitude'] })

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
            options={(transportModes.data ?? []).map((mode) => ({ value: mode.id, label: `${mode.name} (${mode.price_per_km} $/كم للمركبة، تتسع ${mode.capacity})` }))}
            {...form.register('transport_mode_id')}
          />
        </Stack>
        <PointField
          label="نقطة البداية (اختياري)"
          value={startPointOf({ start_latitude: startLatitude, start_longitude: startLongitude })}
          error={errors.start_latitude?.message ?? errors.start_longitude?.message}
          onChange={(point) => {
            const values = startPointValues(point)
            form.setValue('start_latitude', values.start_latitude, { shouldDirty: true, shouldValidate: form.formState.isSubmitted })
            form.setValue('start_longitude', values.start_longitude, { shouldDirty: true })
          }}
        />
        <PlanInterests draft={interests} />
        <Button type="submit" loading={isPending}>
          {plan ? 'حفظ بيانات الخطة' : 'إنشاء الخطة'}
        </Button>
      </Stack>
    </form>
  )
}
