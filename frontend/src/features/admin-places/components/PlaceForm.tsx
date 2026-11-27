import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { WeeklyHoursFields } from '../../../shared/hours/WeeklyHoursFields'
import { Alert, Button, CheckboxField, SelectField, Stack, TextAreaField, TextField } from '../../../shared/ui'
import { useInterests } from '../../catalog/hooks/useCatalog'
import { useGovernorates } from '../../places/hooks/usePlaces'
import type { Place } from '../../places/types'
import { usePlaceForm } from '../hooks/useAdminPlaces'

type PlaceFormProps = {
  place: Place | null
  onSaved: (place: Place) => void
}

export function PlaceForm({ place, onSaved }: PlaceFormProps) {
  const governorates = useGovernorates()
  const interests = useInterests()
  const { form, submit, isPending } = usePlaceForm(place, onSaved)
  const { errors } = form.formState
  const isAlwaysOpen = useWatch({ control: form.control, name: 'is_always_open' })

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{place ? 'بيانات المكان' : 'إضافة مكان'}</h2>
        <FormRootError errors={errors} />
        <Stack direction="row" gap={3} align="start">
          <TextField label="اسم المكان" error={errors.name?.message} {...form.register('name')} />
          <SelectField
            label="المحافظة"
            placeholder="اختر المحافظة"
            options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
            error={errors.governorate_id?.message}
            {...form.register('governorate_id')}
          />
        </Stack>
        <TextAreaField label="الوصف" error={errors.description?.message} {...form.register('description')} />
        <Stack direction="row" gap={3} align="start">
          <TextField label="خط العرض" dir="ltr" inputMode="decimal" error={errors.latitude?.message} {...form.register('latitude')} />
          <TextField label="خط الطول" dir="ltr" inputMode="decimal" error={errors.longitude?.message} {...form.register('longitude')} />
        </Stack>
        <Stack direction="row" gap={3} align="start">
          <TextField label="سعر الدخول (دولار)" hint="اتركه فارغاً أو 0 للدخول المجاني." inputMode="decimal" error={errors.entry_price?.message} {...form.register('entry_price')} />
          <TextField label="مدة الزيارة (دقائق)" inputMode="numeric" error={errors.estimated_duration_minutes?.message} {...form.register('estimated_duration_minutes')} />
        </Stack>
        <Stack direction="row" gap={4}>
          <CheckboxField label="في الهواء الطلق" {...form.register('is_outdoor')} />
          <CheckboxField label="مفعّل (يظهر للسياح)" {...form.register('is_active')} />
        </Stack>
        {(interests.data ?? []).length > 0 && (
          <fieldset>
            <legend>الاهتمامات</legend>
            <Stack direction="row" gap={3}>
              {interests.data?.map((interest) => (
                <CheckboxField key={interest.id} label={interest.short_name} value={String(interest.id)} {...form.register('interest_ids')} />
              ))}
            </Stack>
          </fieldset>
        )}
        <fieldset>
          <legend>ساعات الزيارة</legend>
          <Stack gap={3}>
            <CheckboxField label="مفتوح دائماً" {...form.register('is_always_open')} />
            {errors.is_always_open?.message && <Alert tone="danger">{errors.is_always_open.message}</Alert>}
            {!isAlwaysOpen && <WeeklyHoursFields control={form.control} register={form.register} errors={errors} />}
          </Stack>
        </fieldset>
        <Button type="submit" loading={isPending}>
          {place ? 'حفظ التعديل' : 'إنشاء المكان'}
        </Button>
      </Stack>
    </form>
  )
}
