import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, CheckboxField, SelectField, Stack, TextField } from '../../../shared/ui'
import { useInterests } from '../../catalog/hooks/useCatalog'
import type { ServiceTemplate } from '../../templates/types'
import { useServiceForm } from '../hooks/useProviderServices'
import { pricingUnitLabels, pricingUnits, type ProviderService } from '../types'
import { TemplateFieldInput } from './TemplateFieldInput'

type ServiceFormProps = {
  template: ServiceTemplate
  service: ProviderService | null
  onSaved: (service: ProviderService) => void
}

export function ServiceForm({ template, service, onSaved }: ServiceFormProps) {
  const interests = useInterests()
  const { form, submit, isPending } = useServiceForm(template, service, onSaved)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <Stack>
        <FormRootError errors={errors} />
        <TextField label="اسم الخدمة *" error={errors.name?.message} {...form.register('name')} />
        <Stack direction="row" gap={3} align="start">
          <TextField label="السعر (دولار) *" inputMode="decimal" error={errors.price?.message} {...form.register('price')} />
          <SelectField
            label="وحدة التسعير *"
            placeholder="اختر"
            options={pricingUnits.map((unit) => ({ value: unit, label: pricingUnitLabels[unit] }))}
            error={errors.pricing_unit?.message}
            {...form.register('pricing_unit')}
          />
          <TextField
            label="المدة التقديرية (دقائق)"
            inputMode="numeric"
            error={errors.estimated_duration_minutes?.message}
            {...form.register('estimated_duration_minutes')}
          />
        </Stack>

        {template.requires_location && (
          <fieldset>
            <legend>الموقع *</legend>
            <Stack direction="row" gap={3} align="start">
              <TextField label="خط العرض" dir="ltr" inputMode="decimal" error={errors.latitude?.message} {...form.register('latitude')} />
              <TextField label="خط الطول" dir="ltr" inputMode="decimal" error={errors.longitude?.message} {...form.register('longitude')} />
            </Stack>
          </fieldset>
        )}

        {(template.fields ?? []).length > 0 && (
          <fieldset>
            <legend>بيانات القالب: {template.name}</legend>
            <Stack gap={3}>
              {(template.fields ?? []).map((field) => (
                <TemplateFieldInput
                  key={field.id}
                  field={field}
                  registration={form.register(`values.${field.field_key}`)}
                  error={errors.values?.[field.field_key]?.message}
                />
              ))}
            </Stack>
          </fieldset>
        )}

        {(interests.data ?? []).length > 0 && (
          <fieldset>
            <legend>الاهتمامات المرتبطة (اختياري)</legend>
            <Stack direction="row" gap={3}>
              {interests.data?.map((interest) => (
                <CheckboxField key={interest.id} label={interest.short_name} value={String(interest.id)} {...form.register('interest_ids')} />
              ))}
            </Stack>
          </fieldset>
        )}

        <Button type="submit" loading={isPending}>
          {service ? 'حفظ التعديل' : 'إنشاء الخدمة'}
        </Button>
      </Stack>
    </form>
  )
}
