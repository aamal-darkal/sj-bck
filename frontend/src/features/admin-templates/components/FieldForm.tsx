import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, CheckboxField, SelectField, Stack, TextAreaField, TextField } from '../../../shared/ui'
import { FormActions } from '../../admin-catalog/components/FormActions'
import { dataTypeLabels, dataTypes, type TemplateField } from '../../templates/types'
import { useFieldForm } from '../hooks/useAdminTemplates'

type FieldFormProps = {
  templateId: number
  field: TemplateField | null
  onDone: () => void
}

export function FieldForm({ templateId, field, onDone }: FieldFormProps) {
  const { form, submit, isPending } = useFieldForm(templateId, field, onDone)
  const { errors } = form.formState
  const dataType = useWatch({ control: form.control, name: 'data_type' })
  const isLocked = field?.is_in_use ?? false

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{field ? `تعديل الحقل: ${field.label}` : 'إضافة حقل'}</h2>
        <FormRootError errors={errors} />
        {isLocked && <Alert>أدخلت خدمات قيماً لهذا الحقل، لذا لا يمكن تغيير مفتاحه أو نوعه.</Alert>}
        <TextField label="عنوان الحقل" error={errors.label?.message} {...form.register('label')} />
        <TextField
          label="مفتاح الحقل"
          dir="ltr"
          hint="بالإنكليزية، مثل room_type"
          readOnly={isLocked}
          error={errors.field_key?.message}
          {...form.register('field_key')}
        />
        <SelectField
          label="نوع البيانات"
          disabled={isLocked}
          options={dataTypes.map((type) => ({ value: type, label: dataTypeLabels[type] }))}
          error={errors.data_type?.message}
          {...form.register('data_type')}
        />
        {dataType === 'select' && (
          <TextAreaField label="الخيارات" hint="خيار واحد في كل سطر." error={errors.options?.message} {...form.register('options')} />
        )}
        <TextAreaField label="وصف الحقل (اختياري)" error={errors.description?.message} {...form.register('description')} />
        <CheckboxField label="حقل إلزامي" {...form.register('is_required')} />
        <FormActions isEditing={field !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}
