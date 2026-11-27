import { FormRootError } from '../../../shared/forms/FormRootError'
import { Stack, TextField } from '../../../shared/ui'
import type { SubCategory } from '../../catalog/types'
import { useSubCategoryForm } from '../hooks/useAdminCatalog'
import { FormActions } from './FormActions'

type SubCategoryFormProps = {
  categoryId: number
  subCategory: SubCategory | null
  onDone: () => void
}

export function SubCategoryForm({ categoryId, subCategory, onDone }: SubCategoryFormProps) {
  const { form, submit, isPending } = useSubCategoryForm(categoryId, subCategory, onDone)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack gap={2}>
        <FormRootError errors={errors} />
        <TextField
          label={subCategory ? 'الاسم الجديد للتصنيف الفرعي' : 'تصنيف فرعي جديد'}
          error={errors.name?.message}
          {...form.register('name')}
        />
        <FormActions isEditing={subCategory !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}
