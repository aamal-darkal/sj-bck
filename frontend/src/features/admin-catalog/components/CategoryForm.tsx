import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, CheckboxField, Stack, TextField } from '../../../shared/ui'
import { tripTypeLabels, type Category } from '../../catalog/types'
import { useCategoryForm } from '../hooks/useAdminCatalog'
import { FormActions } from './FormActions'

type CategoryFormProps = {
  category: Category | null
  onDone: () => void
}

export function CategoryForm({ category, onDone }: CategoryFormProps) {
  const { form, submit, isPending } = useCategoryForm(category, onDone)
  const { errors } = form.formState
  const [medical, educational] = useWatch({ control: form.control, name: ['medical', 'educational'] })

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{category ? `تعديل التصنيف: ${category.name}` : 'إضافة تصنيف'}</h2>
        <FormRootError errors={errors} />
        <TextField label="اسم التصنيف" error={errors.name?.message} {...form.register('name')} />
        <fieldset>
          <legend>أنواع الرحلات</legend>
          <Stack gap={2}>
            <CheckboxField label={tripTypeLabels.tourism} {...form.register('tourism')} />
            <CheckboxField label={tripTypeLabels.medical} {...form.register('medical')} />
            {medical && <CheckboxField label="تصنيف محوري في الرحلات العلاجية" {...form.register('medical_anchor')} />}
            <CheckboxField label={tripTypeLabels.educational} {...form.register('educational')} />
            {educational && <CheckboxField label="تصنيف محوري في الرحلات التعليمية" {...form.register('educational_anchor')} />}
            {errors.tourism?.message && <Alert tone="danger">{errors.tourism.message}</Alert>}
          </Stack>
        </fieldset>
        <CheckboxField label="يمكن لمزودي هذا التصنيف نشر رحلات جماعية (مكاتب سياحية)" {...form.register('offers_group_trips')} />
        <FormActions isEditing={category !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}
