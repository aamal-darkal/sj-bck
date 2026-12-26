import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { pointFromStrings, pointToStrings } from '../../../shared/geo/syria'
import { Alert, Button, CheckboxField, SelectField, Stack, TextAreaField, TextField } from '../../../shared/ui'
import { useCategories, useInterests } from '../../catalog/hooks/useCatalog'
import { PointField } from '../../map/components/PointField'
import { useGovernorates } from '../../places/hooks/usePlaces'
import { useDetailsForm } from '../hooks/useProfile'
import type { FullProfile } from '../types'

export function DetailsSection({ profile, readOnly }: { profile: FullProfile; readOnly: boolean }) {
  const categories = useCategories()
  const interests = useInterests()
  const governorates = useGovernorates()
  const { form, submit, isPending, isSaved } = useDetailsForm(profile)
  const { errors } = form.formState
  const [governorateId, latitude, longitude] = useWatch({ control: form.control, name: ['governorate_id', 'latitude', 'longitude'] })
  const subCategories = categories.data?.find((category) => category.id === profile.main_category_id)?.sub_categories ?? []
  const subCategoryError =
    errors.sub_category_ids?.message ?? (Array.isArray(errors.sub_category_ids) ? errors.sub_category_ids.find(Boolean)?.message : undefined)

  return (
    <form onSubmit={submit} noValidate>
      <fieldset disabled={readOnly}>
        <Stack>
          <h2>بيانات المنشأة</h2>
          <FormRootError errors={errors} />
          {isSaved && <Alert tone="success">تم حفظ البيانات.</Alert>}
          <p>التصنيف الرئيسي: {profile.main_category_name} (لا يمكن تغييره)</p>
          <TextField label="اسم المنشأة" error={errors.business_name?.message} {...form.register('business_name')} />
          <TextAreaField label="الوصف" error={errors.description?.message} {...form.register('description')} />
          <SelectField
            label="المحافظة"
            placeholder="اختر المحافظة"
            options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
            error={errors.governorate_id?.message}
            {...form.register('governorate_id', { onChange: () => form.setValue('apply_governorate_to_services', false) })}
            value={governorateId}
          />
          {governorateId !== '' && governorateId !== String(profile.governorate_id ?? '') && (
            <CheckboxField label="انقل كل خدماتي إلى هذه المحافظة أيضاً" {...form.register('apply_governorate_to_services')} />
          )}
          <PointField
            label="موقع المنشأة (اختياري)"
            value={pointFromStrings(latitude, longitude)}
            error={errors.latitude?.message ?? errors.longitude?.message}
            onChange={(point) => {
              const values = pointToStrings(point)
              form.setValue('latitude', values.latitude, { shouldDirty: true, shouldValidate: form.formState.isSubmitted })
              form.setValue('longitude', values.longitude, { shouldDirty: true })
            }}
          />
          {subCategories.length > 0 && (
            <fieldset>
              <legend>التصنيفات الفرعية</legend>
              <Stack direction="row" gap={3}>
                {subCategories.map((subCategory) => (
                  <CheckboxField key={subCategory.id} label={subCategory.name} value={String(subCategory.id)} {...form.register('sub_category_ids')} />
                ))}
              </Stack>
              {subCategoryError && <Alert tone="danger">{subCategoryError}</Alert>}
            </fieldset>
          )}
          {(interests.data ?? []).length > 0 && (
            <fieldset>
              <legend>الاهتمامات المرتبطة</legend>
              <Stack direction="row" gap={3}>
                {interests.data?.map((interest) => (
                  <CheckboxField key={interest.id} label={interest.short_name} value={String(interest.id)} {...form.register('interest_ids')} />
                ))}
              </Stack>
            </fieldset>
          )}
          {!readOnly && (
            <Button type="submit" loading={isPending}>
              حفظ البيانات
            </Button>
          )}
        </Stack>
      </fieldset>
    </form>
  )
}
