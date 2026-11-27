import { useForm } from 'react-hook-form'
import { Button, SelectField, Stack, TextField } from '../../../shared/ui'
import type { UserFilters } from '../api/adminUsersApi'
import { roleLabels } from '../labels'

type FilterValues = Omit<UserFilters, 'page'>

type UserFiltersFormProps = {
  initial: FilterValues
  onApply: (values: FilterValues) => void
}

export function UserFiltersForm({ initial, onApply }: UserFiltersFormProps) {
  const form = useForm<FilterValues>({ defaultValues: initial })

  return (
    <form onSubmit={form.handleSubmit(onApply)} role="search">
      <Stack direction="row" gap={3} align="end">
        <TextField label="بحث بالاسم أو البريد" type="search" {...form.register('search')} />
        <SelectField
          label="الدور"
          placeholder="الكل"
          options={Object.entries(roleLabels).map(([value, label]) => ({ value, label }))}
          {...form.register('role')}
        />
        <SelectField
          label="الحالة"
          placeholder="الكل"
          options={[
            { value: 'active', label: 'نشط' },
            { value: 'blocked', label: 'محظور' },
          ]}
          {...form.register('status')}
        />
        <Button type="submit">تطبيق</Button>
      </Stack>
    </form>
  )
}
