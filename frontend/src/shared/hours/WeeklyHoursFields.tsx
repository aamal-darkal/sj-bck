import { useFieldArray, useWatch, type ArrayPath, type Control, type FieldErrors, type FieldValues, type Path, type UseFormRegister } from 'react-hook-form'
import { Button, CheckboxField, Stack, TextField } from '../ui'
import { weekdayLabels } from '../utils/weekdays'
import type { DayHours } from './weeklyHours'

/** Any form that keeps its weekly hours under "days". */
type WithDays = FieldValues & { days: DayHours[] }

type WeeklyHoursFieldsProps<T extends WithDays> = {
  control: Control<T>
  register: UseFormRegister<T>
  errors: FieldErrors<T>
  readOnly?: boolean
}

type DayRowProps<T extends WithDays> = WeeklyHoursFieldsProps<T> & { day: number }

function DayRow<T extends WithDays>({ day, control, register, errors, readOnly = false }: DayRowProps<T>) {
  const path = (suffix: string) => `days.${day}.${suffix}` as Path<T>
  const { fields, append, remove } = useFieldArray({ control, name: `days.${day}.shifts` as ArrayPath<T> })
  const isOpen = useWatch({ control, name: path('open') })
  const dayErrors = (errors.days as FieldErrors<{ days: DayHours[] }>['days'])?.[day]?.shifts

  return (
    <fieldset aria-label={weekdayLabels[day]}>
      <Stack direction="row" gap={3} align="end">
        <CheckboxField label={`${weekdayLabels[day]} — مفتوح`} {...register(path('open'))} />
        {!isOpen && <span>مغلق</span>}
        {isOpen &&
          fields.map((field, shift) => (
            <Stack key={field.id} direction="row" gap={2} align="end">
              <TextField label={`من (${shift + 1})`} type="time" error={dayErrors?.[shift]?.opens_at?.message} {...register(path(`shifts.${shift}.opens_at`))} />
              <TextField label={`إلى (${shift + 1})`} type="time" error={dayErrors?.[shift]?.closes_at?.message} {...register(path(`shifts.${shift}.closes_at`))} />
              {!readOnly && shift === 1 && (
                <Button variant="secondary" onClick={() => remove(1)}>
                  إزالة الفترة
                </Button>
              )}
            </Stack>
          ))}
        {isOpen && !readOnly && fields.length < 2 && (
          <Button variant="secondary" onClick={() => append({ opens_at: '16:00', closes_at: '21:00' } as never)}>
            إضافة فترة ثانية
          </Button>
        )}
      </Stack>
    </fieldset>
  )
}

/** A 7-day grid: each day closed, or open with one or two shifts. */
export function WeeklyHoursFields<T extends WithDays>(props: WeeklyHoursFieldsProps<T>) {
  return (
    <Stack gap={3}>
      {weekdayLabels.map((_, day) => (
        <DayRow key={day} day={day} {...props} />
      ))}
    </Stack>
  )
}
