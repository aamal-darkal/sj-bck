import type { UseFormRegisterReturn } from 'react-hook-form'
import { CheckboxField, SelectField, TextField } from '../../../shared/ui'
import type { TemplateField } from '../../templates/types'

type TemplateFieldInputProps = {
  field: TemplateField
  registration: UseFormRegisterReturn
  error?: string
}

const inputTypes = { text: 'text', number: 'number', date: 'date', time: 'time', url: 'url' } as const

/** The input that fits a template field's data type. */
export function TemplateFieldInput({ field, registration, error }: TemplateFieldInputProps) {
  const label = field.is_required ? `${field.label} *` : field.label
  const hint = field.description ?? undefined

  if (field.data_type === 'boolean') {
    return <CheckboxField label={field.label} error={error} {...registration} />
  }

  if (field.data_type === 'select') {
    return (
      <SelectField
        label={label}
        hint={hint}
        placeholder="اختر"
        options={(field.options ?? []).map((option) => ({ value: option, label: option }))}
        error={error}
        {...registration}
      />
    )
  }

  return (
    <TextField
      label={label}
      hint={hint}
      type={inputTypes[field.data_type]}
      step={field.data_type === 'number' ? 'any' : undefined}
      dir={field.data_type === 'url' ? 'ltr' : undefined}
      error={error}
      {...registration}
    />
  )
}
