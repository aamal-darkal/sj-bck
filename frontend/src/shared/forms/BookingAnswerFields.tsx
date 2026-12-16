import type { UseFormRegisterReturn } from 'react-hook-form'
import { CheckboxField, SelectField, Stack, TextField } from '../ui'
import type { BookingField } from './bookingFields'

type BookingAnswerFieldsProps = {
  fields: BookingField[]
  /** Registers `answers.{key}` on the parent form. */
  register: (name: `answers.${string}`) => UseFormRegisterReturn
  /** Error messages by field key. */
  errors: Record<string, string | undefined>
}

/** The inputs of a service's booking fields, drawn from the provider's definition. */
export function BookingAnswerFields({ fields, register, errors }: BookingAnswerFieldsProps) {
  if (fields.length === 0) {
    return null
  }

  return (
    <fieldset aria-label="بيانات يطلبها المزوّد">
      <Stack gap={3}>
        {fields.map((field) => {
          const label = field.required || field.type === 'boolean' ? field.label : `${field.label} (اختياري)`
          const registration = register(`answers.${field.key}`)

          switch (field.type) {
            case 'boolean':
              return <CheckboxField key={field.key} label={field.label} error={errors[field.key]} {...registration} />
            case 'select':
              return (
                <SelectField
                  key={field.key}
                  label={label}
                  placeholder="اختر"
                  error={errors[field.key]}
                  options={(field.options ?? []).map((option) => ({ value: option, label: option }))}
                  {...registration}
                />
              )
            case 'number':
              return <TextField key={field.key} label={label} type="number" step="any" error={errors[field.key]} {...registration} />
            case 'date':
              return <TextField key={field.key} label={label} type="date" error={errors[field.key]} {...registration} />
            default:
              return <TextField key={field.key} label={label} error={errors[field.key]} {...registration} />
          }
        })}
      </Stack>
    </fieldset>
  )
}
