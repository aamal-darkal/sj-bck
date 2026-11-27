import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, CheckboxField, QueryState, SelectField, Stack, TextAreaField, TextField } from '../../../shared/ui'
import { FormActions } from '../../admin-catalog/components/FormActions'
import { useCategories } from '../../catalog/hooks/useCatalog'
import type { ServiceTemplate } from '../../templates/types'
import { useTemplateForm } from '../hooks/useAdminTemplates'

type TemplateFormProps = {
  template: ServiceTemplate | null
  onSaved: (template: ServiceTemplate) => void
}

export function TemplateForm({ template, onSaved }: TemplateFormProps) {
  const categories = useCategories()
  const { form, submit, isPending } = useTemplateForm(template, onSaved)
  const { errors } = form.formState
  const categoryId = useWatch({ control: form.control, name: 'category_id' })
  const subCategories = categories.data?.find((category) => String(category.id) === categoryId)?.sub_categories ?? []
  const isCategoryLocked = (template?.services_count ?? 0) > 0

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <h2>{template ? 'بيانات القالب' : 'إضافة قالب'}</h2>
        <FormRootError errors={errors} />
        <QueryState isPending={categories.isPending} error={categories.error}>
          <SelectField
            label="التصنيف الرئيسي"
            placeholder="اختر التصنيف"
            disabled={isCategoryLocked}
            options={(categories.data ?? []).map((category) => ({ value: category.id, label: category.name }))}
            error={errors.category_id?.message}
            {...form.register('category_id', { onChange: () => form.setValue('sub_category_id', '') })}
          />
          <SelectField
            label="التصنيف الفرعي"
            placeholder="عام لكل التصنيف"
            disabled={isCategoryLocked}
            options={subCategories.map((subCategory) => ({ value: subCategory.id, label: subCategory.name }))}
            error={errors.sub_category_id?.message}
            {...form.register('sub_category_id')}
          />
          {isCategoryLocked && <Alert>لا يمكن تغيير تصنيف هذا القالب لأن خدمات تستخدمه.</Alert>}
        </QueryState>
        <TextField label="اسم القالب" error={errors.name?.message} {...form.register('name')} />
        <TextAreaField label="الوصف" error={errors.description?.message} {...form.register('description')} />
        <CheckboxField label="تتطلب الخدمة موقعاً جغرافياً" {...form.register('requires_location')} />
        <FormActions isEditing={template !== null} isPending={isPending} />
      </Stack>
    </form>
  )
}
