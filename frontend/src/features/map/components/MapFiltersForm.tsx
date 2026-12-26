import { useForm, useWatch } from 'react-hook-form'
import { Button, CheckboxField, SelectField, Stack, TextField } from '../../../shared/ui'
import { useCategories, useInterests } from '../../catalog/hooks/useCatalog'
import { useGovernorates } from '../../places/hooks/usePlaces'
import type { MapFilters } from '../types'

type MapFiltersFormProps = {
  filters: MapFilters
  onApply: (filters: MapFilters) => void
}

/** Place-only and service-only filters appear only for the kind they belong to. */
export function MapFiltersForm({ filters, onApply }: MapFiltersFormProps) {
  const governorates = useGovernorates()
  const interests = useInterests()
  const categories = useCategories()
  const form = useForm<MapFilters>({ defaultValues: filters })
  const type = useWatch({ control: form.control, name: 'type' })

  return (
    <form onSubmit={form.handleSubmit(onApply)} role="search" aria-label="تصفية الخريطة">
      <Stack gap={3}>
        <SelectField
          label="العرض"
          options={[
            { value: 'both', label: 'الأماكن والخدمات' },
            { value: 'places', label: 'الأماكن فقط' },
            { value: 'services', label: 'الخدمات فقط' },
          ]}
          {...form.register('type')}
        />
        <TextField label="بحث" type="search" {...form.register('search')} />
        <SelectField
          label="الاهتمام"
          placeholder="كل الاهتمامات"
          options={(interests.data ?? []).map((interest) => ({ value: interest.id, label: interest.short_name }))}
          {...form.register('interest_id')}
        />
        {type === 'places' && (
          <>
            <SelectField
              label="المحافظة"
              placeholder="كل المحافظات"
              options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
              {...form.register('governorate_id')}
            />
            <SelectField
              label="المكان"
              placeholder="داخلي وخارجي"
              options={[
                { value: '1', label: 'في الهواء الطلق' },
                { value: '0', label: 'داخلي' },
              ]}
              {...form.register('outdoor')}
            />
            <CheckboxField label="دخول مجاني فقط" {...form.register('free')} />
          </>
        )}
        {type === 'services' && (
          <>
            <SelectField
              label="التصنيف"
              placeholder="كل التصنيفات"
              options={(categories.data ?? []).map((category) => ({ value: category.id, label: category.name }))}
              {...form.register('category_id')}
            />
            <CheckboxField label="خدمات قابلة للحجز فقط" {...form.register('bookable')} />
          </>
        )}
        <Button type="submit">تطبيق</Button>
      </Stack>
    </form>
  )
}
