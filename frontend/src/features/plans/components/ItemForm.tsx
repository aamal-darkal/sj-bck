import { useState } from 'react'
import { useWatch } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { useItemForm, useItemSearch } from '../hooks/usePlans'
import { itemTypeLabels, type Plan, type PlanItem } from '../types'

type ItemFormProps = {
  plan: Plan
  item: PlanItem | null
  onDone: () => void
}

export function ItemForm({ plan, item, onDone }: ItemFormProps) {
  const { form, submit, isPending } = useItemForm(plan, item, onDone)
  const { errors } = form.formState
  const itemType = useWatch({ control: form.control, name: 'item_type' })
  const [search, setSearch] = useState('')
  const kind = itemType === 'place' ? 'place' : 'service'
  const results = useItemSearch(kind, search)
  const days = Array.from({ length: plan.duration_days }, (_, index) => ({ value: index + 1, label: `اليوم ${index + 1}` }))
  const current = item?.place ?? item?.service
  const options = [
    ...(current && !results.data?.some((result) => result.id === current.id) ? [{ value: current.id, label: current.name }] : []),
    ...(results.data ?? []).map((result) => ({ value: result.id, label: result.label })),
  ]

  return (
    <form onSubmit={submit} noValidate aria-label={item ? 'تعديل عنصر' : 'إضافة عنصر'}>
      <Stack gap={3}>
        <h3>{item ? 'تعديل العنصر' : 'إضافة إلى الخطة'}</h3>
        <FormRootError errors={errors} />
        <Stack direction="row" gap={3} align="start">
          <SelectField
            label="النوع"
            options={(['place', 'service', 'stay', 'free_time'] as const).map((type) => ({ value: type, label: itemTypeLabels[type] }))}
            {...form.register('item_type')}
          />
          <SelectField label={itemType === 'stay' ? 'يوم الوصول' : 'اليوم'} options={days} error={errors.day_no?.message} {...form.register('day_no')} />
          {itemType === 'stay' && (
            <SelectField label="يوم المغادرة" placeholder="اختر" options={days} error={errors.end_day_no?.message} {...form.register('end_day_no')} />
          )}
        </Stack>
        {itemType !== 'free_time' && (
          <Stack direction="row" gap={3} align="start">
            <TextField label={itemType === 'place' ? 'ابحث عن مكان' : 'ابحث عن خدمة'} type="search" value={search} onChange={(event) => setSearch(event.target.value)} />
            {itemType === 'place' ? (
              <SelectField label="المكان" placeholder="اختر" options={options} error={errors.place_id?.message} {...form.register('place_id')} />
            ) : (
              <SelectField label="الخدمة" placeholder="اختر" options={options} error={errors.service_id?.message} {...form.register('service_id')} />
            )}
          </Stack>
        )}
        <Stack direction="row" gap={3} align="start">
          <TextField label={itemType === 'stay' ? 'وقت الوصول' : 'من الساعة'} type="time" error={errors.start_time?.message} {...form.register('start_time')} />
          <TextField label={itemType === 'stay' ? 'وقت المغادرة' : 'إلى الساعة'} type="time" error={errors.end_time?.message} {...form.register('end_time')} />
        </Stack>
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            {item ? 'حفظ' : 'إضافة'}
          </Button>
          {item && (
            <Button variant="secondary" onClick={onDone}>
              إلغاء
            </Button>
          )}
        </Stack>
      </Stack>
    </form>
  )
}
