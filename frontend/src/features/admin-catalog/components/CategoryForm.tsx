import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, CheckboxField, InfoHeading, Stack, TextField } from '../../../shared/ui'
import { tripTypeLabels, type Category } from '../../catalog/types'
import { useCategoryForm } from '../hooks/useAdminCatalog'
import styles from './CategoryForm.module.css'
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
        <InfoHeading info="التصنيف الرئيسي مثل فندق أو مطعم. أما التصنيف الفرعي فيُضاف بفتح تصنيفه الرئيسي من القائمة في الأسفل.">
          <h2>{category ? `تعديل التصنيف الرئيسي: ${category.name}` : 'إضافة تصنيف رئيسي جديد'}</h2>
        </InfoHeading>
        <FormRootError errors={errors} />
        <TextField label="اسم التصنيف" error={errors.name?.message} {...form.register('name')} />
        <fieldset>
          <legend>أنواع الرحلات</legend>
          <div className={styles.tripTypes}>
            <CheckboxField label={tripTypeLabels.tourism} {...form.register('tourism')} />
            <div>
              <CheckboxField label={tripTypeLabels.medical} {...form.register('medical')} />
              {medical && (
                <div className={styles.anchor}>
                  <CheckboxField label="تصنيف محوري في الرحلات العلاجية" {...form.register('medical_anchor')} />
                </div>
              )}
            </div>
            <div>
              <CheckboxField label={tripTypeLabels.educational} {...form.register('educational')} />
              {educational && (
                <div className={styles.anchor}>
                  <CheckboxField label="تصنيف محوري في الرحلات التعليمية" {...form.register('educational_anchor')} />
                </div>
              )}
            </div>
          </div>
          {errors.tourism?.message && <Alert tone="danger">{errors.tourism.message}</Alert>}
        </fieldset>
        <CheckboxField label="يمكن لمزودي هذا التصنيف نشر رحلات جماعية (مكاتب سياحية)" {...form.register('offers_group_trips')} />
        <FormActions isEditing={category !== null} isPending={isPending} onCancel={onDone} />
      </Stack>
    </form>
  )
}
