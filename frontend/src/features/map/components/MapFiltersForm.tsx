import { useForm, useWatch } from 'react-hook-form'
import { Button, CheckboxField, CheckboxGroup, RangeField, SelectField, Stack, TextField } from '../../../shared/ui'
import { useCategories, useInterests } from '../../catalog/hooks/useCatalog'
import { useGovernorates } from '../../places/hooks/usePlaces'
import type { MapFilters } from '../types'

type MapFiltersFormProps = {
  filters: MapFilters
  isApplying: boolean
  onApply: (filters: MapFilters) => void
}

/** Place-only and service-only filters appear only for the kind they belong to; the category also shows for both kinds, so that restaurants or hotels are easy to find. */
export function MapFiltersForm({ filters, isApplying, onApply }: MapFiltersFormProps) {
  const governorates = useGovernorates()
  const interests = useInterests()
  const categories = useCategories()
  const form = useForm<MapFilters>({ defaultValues: filters })
  const [type, nearby, radius, categoryId] = useWatch({ control: form.control, name: ['type', 'nearby', 'radius_km', 'category_id'] })
  const subCategories = (type !== 'places' && categories.data?.find((category) => String(category.id) === categoryId)?.sub_categories) || []

  return (
    <form onSubmit={form.handleSubmit(onApply)} role="search" aria-label="تصفية الخريطة">
      <Stack gap={2}>
        <CheckboxGroup label="العرض">
          <CheckboxField label="أماكن" checked={type !== 'services'} onChange={() => form.setValue('type', type === 'services' ? 'both' : 'services')} />
          <CheckboxField label="خدمات" checked={type !== 'places'} onChange={() => form.setValue('type', type === 'places' ? 'both' : 'places')} />
        </CheckboxGroup>
        {type !== 'both' && (
          <CheckboxGroup label={type === 'places' ? 'خيارات الأماكن' : 'خيارات الخدمات'} stacked>
            {type === 'places' && <CheckboxField label="دخول مجاني فقط" {...form.register('free')} />}
            {type === 'services' && <CheckboxField label="خدمات قابلة للحجز فقط" {...form.register('bookable')} />}
          </CheckboxGroup>
        )}
        <CheckboxGroup label="المسافة" stacked>
          <CheckboxField label="القريبة مني" {...form.register('nearby')} />
          {nearby && <RangeField label={`المسافة: ${radius} كم`} {...form.register('radius_km', { valueAsNumber: true })} min={5} max={50} step={5} />}
        </CheckboxGroup>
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
        {type === 'places' && (
          <SelectField
            inlineLabel
            label="المكان"
            placeholder="داخلي وخارجي"
            options={[
              { value: '1', label: 'في الهواء الطلق' },
              { value: '0', label: 'داخلي' },
            ]}
            {...form.register('outdoor')}
          />
        )}
        {type !== 'places' && (
          <SelectField
            inlineLabel
            label="تصنيف الخدمات"
            placeholder="كل التصنيفات"
            title="اختيار تصنيف يعرض الخدمات فقط"
            options={(categories.data ?? []).map((category) => ({ value: category.id, label: category.name }))}
            {...form.register('category_id', { onChange: () => form.setValue('sub_category_id', '') })}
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
        <Button type="submit" loading={isApplying}>تطبيق</Button>
      </Stack>
    </form>
  )
}
