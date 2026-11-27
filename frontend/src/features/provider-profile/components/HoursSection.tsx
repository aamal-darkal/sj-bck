import { useFieldArray, useWatch, type Control, type UseFormRegister, type FieldErrors } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, CheckboxField, Stack, TextField } from '../../../shared/ui'
import { weekdayLabels } from '../../provider-services/types'
import { useHoursForm } from '../hooks/useProfile'
import type { HoursValues } from '../schemas'
import type { FullProfile } from '../types'

type DayRowProps = {
  day: number
  control: Control<HoursValues>
  register: UseFormRegister<HoursValues>
  errors: FieldErrors<HoursValues>
  readOnly: boolean
}

function DayRow({ day, control, register, errors, readOnly }: DayRowProps) {
  const { fields, append, remove } = useFieldArray({ control, name: `days.${day}.shifts` })
  const isOpen = useWatch({ control, name: `days.${day}.open` })
  const dayErrors = errors.days?.[day]?.shifts

  return (
    <fieldset aria-label={weekdayLabels[day]}>
      <Stack direction="row" gap={3} align="end">
        <CheckboxField label={`${weekdayLabels[day]} — مفتوح`} {...register(`days.${day}.open`)} />
        {!isOpen && <span>مغلق</span>}
        {isOpen &&
          fields.map((field, shift) => (
            <Stack key={field.id} direction="row" gap={2} align="end">
              <TextField label={`من (${shift + 1})`} type="time" error={dayErrors?.[shift]?.opens_at?.message} {...register(`days.${day}.shifts.${shift}.opens_at`)} />
              <TextField label={`إلى (${shift + 1})`} type="time" error={dayErrors?.[shift]?.closes_at?.message} {...register(`days.${day}.shifts.${shift}.closes_at`)} />
              {!readOnly && shift === 1 && (
                <Button variant="secondary" onClick={() => remove(1)}>
                  إزالة الفترة
                </Button>
              )}
            </Stack>
          ))}
        {isOpen && !readOnly && fields.length < 2 && (
          <Button variant="secondary" onClick={() => append({ opens_at: '16:00', closes_at: '21:00' })}>
            إضافة فترة ثانية
          </Button>
        )}
      </Stack>
    </fieldset>
  )
}

export function HoursSection({ profile, readOnly }: { profile: FullProfile; readOnly: boolean }) {
  const { form, submit, isPending, isSaved } = useHoursForm(profile)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <fieldset disabled={readOnly}>
        <Stack>
          <h2>ساعات العمل</h2>
          <FormRootError errors={errors} />
          {isSaved && <Alert tone="success">تم حفظ ساعات العمل.</Alert>}
          {weekdayLabels.map((_, day) => (
            <DayRow key={day} day={day} control={form.control} register={form.register} errors={errors} readOnly={readOnly} />
          ))}
          {!readOnly && (
            <Button type="submit" loading={isPending}>
              حفظ ساعات العمل
            </Button>
          )}
        </Stack>
      </fieldset>
    </form>
  )
}
