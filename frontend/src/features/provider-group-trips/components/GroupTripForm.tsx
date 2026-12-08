import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, Stack, TextAreaField, TextField } from '../../../shared/ui'
import type { GroupTrip } from '../../group-trips/types'
import { useTripForm } from '../hooks/useOfficeGroupTrips'

type GroupTripFormProps = {
  trip: GroupTrip | null
  onCancel: () => void
}

export function GroupTripForm({ trip, onCancel }: GroupTripFormProps) {
  const { form, submit, isPending } = useTripForm(trip)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label={trip ? 'تعديل الرحلة' : 'رحلة جديدة'}>
      <Stack>
        <FormRootError errors={errors} />
        <TextField label="عنوان الرحلة" error={errors.title?.message} {...form.register('title')} />
        <TextAreaField label="البرنامج" rows={6} error={errors.program?.message} {...form.register('program')} />
        <Stack direction="row" gap={3} align="start">
          <TextField label="تاريخ البداية" type="date" error={errors.start_date?.message} {...form.register('start_date')} />
          <TextField label="تاريخ النهاية" type="date" error={errors.end_date?.message} {...form.register('end_date')} />
        </Stack>
        <Stack direction="row" gap={3} align="start">
          <TextField label="السعر للشخص (دولار)" inputMode="decimal" error={errors.price?.message} {...form.register('price')} />
          <TextField label="عدد المقاعد" inputMode="numeric" error={errors.capacity?.message} {...form.register('capacity')} />
        </Stack>
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            {trip ? 'حفظ التعديل' : 'نشر الرحلة'}
          </Button>
          <Button variant="secondary" onClick={onCancel}>
            إلغاء
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}
