import { useForm } from 'react-hook-form'
import { Alert, Button, CheckboxField, SelectField, Stack, TextField } from '../../../shared/ui'
import { useInterests } from '../../catalog/hooks/useCatalog'
import { useGovernorates, useNearMe } from '../hooks/usePlaces'
import type { PlaceFilters } from '../types'

type FormValues = Pick<PlaceFilters, 'search' | 'governorate_id' | 'interest_id' | 'outdoor' | 'free'>

type PlaceFiltersFormProps = {
  filters: PlaceFilters
  onApply: (changes: Partial<Omit<PlaceFilters, 'page'>>) => void
}

export function PlaceFiltersForm({ filters, onApply }: PlaceFiltersFormProps) {
  const governorates = useGovernorates()
  const interests = useInterests()
  const form = useForm<FormValues>({ defaultValues: filters })
  const nearMe = useNearMe((near) => onApply({ near }))

  return (
    <Stack gap={3}>
      <form onSubmit={form.handleSubmit(onApply)} role="search" aria-label="البحث عن الأماكن">
        <Stack direction="row" gap={3} align="end">
          <TextField label="بحث" type="search" {...form.register('search')} />
          <SelectField
            label="المحافظة"
            placeholder="كل المحافظات"
            options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
            {...form.register('governorate_id')}
          />
          <SelectField
            label="الاهتمام"
            placeholder="كل الاهتمامات"
            options={(interests.data ?? []).map((interest) => ({ value: interest.id, label: interest.short_name }))}
            {...form.register('interest_id')}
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
          <Button type="submit">بحث</Button>
        </Stack>
      </form>
      <Stack direction="row" gap={3} align="center">
        {filters.near ? (
          <>
            <span>الأماكن ضمن {filters.radius_km} كم من موقعك، الأقرب أولاً.</span>
            <Button variant="secondary" onClick={() => onApply({ near: null })}>
              إلغاء البحث القريب
            </Button>
          </>
        ) : (
          <Button variant="secondary" loading={nearMe.isLocating} onClick={nearMe.locate}>
            الأماكن القريبة مني
          </Button>
        )}
      </Stack>
      {nearMe.problem && <Alert tone="warning">{nearMe.problem}</Alert>}
    </Stack>
  )
}
