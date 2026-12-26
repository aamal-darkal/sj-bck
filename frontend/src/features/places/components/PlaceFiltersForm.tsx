import { useForm, useWatch } from 'react-hook-form'
import { Button, CheckboxField, CheckboxGroup, SelectField, Stack, TextField } from '../../../shared/ui'
import { useCategories, useInterests } from '../../catalog/hooks/useCatalog'
import { tripTypeLabels, type Category } from '../../catalog/types'
import { shownKinds } from '../hooks/useExplore'
import { useGovernorates } from '../hooks/usePlaces'
import type { ExploreFilters } from '../types'
import styles from './PlaceFiltersForm.module.css'

type FormValues = Omit<ExploreFilters, 'page'>

type PlaceFiltersFormProps = {
  filters: ExploreFilters
  onApply: (changes: FormValues) => void
}

/** Choosing a filter that belongs to one kind hides the filters of the other. */
export function PlaceFiltersForm({ filters, onApply }: PlaceFiltersFormProps) {
  const governorates = useGovernorates()
  const interests = useInterests()
  const categories = useCategories()
  const form = useForm<FormValues>({ defaultValues: filters })
  const values = useWatch({ control: form.control }) as FormValues
  const shown = shownKinds(values)
  const subCategories = (shown.services && categories.data?.find((category) => String(category.id) === values.category_id)?.sub_categories) || []
  const inTripTypes = (category: Category) => {
    const chosen = category.trip_types.filter(({ trip_type }) => form.getValues(trip_type))
    return chosen.length > 0 || !(['tourism', 'medical', 'educational'] as const).some((type) => form.getValues(type))
  }
  const resetSubCategory = { onChange: () => form.setValue('sub_category_id', '') }
  const resetCategory = {
    onChange: () => {
      form.setValue('category_id', '')
      form.setValue('sub_category_id', '')
    },
  }

  return (
    <form onSubmit={form.handleSubmit(onApply)} role="search" aria-label="البحث عن الأماكن والخدمات" className={styles.form}>
      <Stack gap={2}>
        <CheckboxGroup label="نوع الرحلة">
          <CheckboxField label={tripTypeLabels.tourism} {...form.register('tourism', resetCategory)} />
          <CheckboxField label={tripTypeLabels.medical} {...form.register('medical', resetCategory)} />
          <CheckboxField label={tripTypeLabels.educational} {...form.register('educational', resetCategory)} />
        </CheckboxGroup>
        <CheckboxGroup label="العرض">
          <CheckboxField label="أماكن" {...form.register('show_places')} disabled={!shown.allowPlaces} title={shown.allowPlaces ? undefined : 'الأماكن للرحلات السياحية'} />
          <CheckboxField label="خدمات" {...form.register('show_services')} />
        </CheckboxGroup>
        {shown.places && (
          <CheckboxGroup label="خيارات الأماكن" stacked>
            <CheckboxField label="دخول مجاني فقط" {...form.register('free')} />
          </CheckboxGroup>
        )}
        <TextField label="بحث" type="search" inlineLabel {...form.register('search')} />
        <SelectField
          inlineLabel
          label="الاهتمام"
          placeholder="كل الاهتمامات"
          options={(interests.data ?? []).map((interest) => ({ value: interest.id, label: interest.short_name }))}
          {...form.register('interest_id')}
        />
        <SelectField
          inlineLabel
          label="المحافظة"
          placeholder="كل المحافظات"
          options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
          {...form.register('governorate_id')}
        />
        {shown.services && (
          <SelectField
            inlineLabel
            label="تصنيف الخدمات"
            placeholder="كل التصنيفات"
            title="اختيار تصنيف يعرض الخدمات فقط"
            options={(categories.data ?? []).filter(inTripTypes).map((category) => ({ value: category.id, label: category.name }))}
            {...form.register('category_id', resetSubCategory)}
          />
        )}
        {subCategories.length > 0 && (
          <SelectField
            inlineLabel
            label="التصنيف الفرعي"
            placeholder="كل التصنيفات الفرعية"
            options={subCategories.map((subCategory) => ({ value: subCategory.id, label: subCategory.name }))}
            {...form.register('sub_category_id')}
          />
        )}
        {shown.places && (
          <SelectField
            inlineLabel
            label="المكان"
            placeholder="داخلي وخارجي"
            title="هذا الخيار يعرض الأماكن فقط"
            options={[
              { value: '1', label: 'في الهواء الطلق' },
              { value: '0', label: 'داخلي' },
            ]}
            {...form.register('outdoor')}
          />
        )}
        <Button type="submit">بحث</Button>
      </Stack>
    </form>
  )
}
