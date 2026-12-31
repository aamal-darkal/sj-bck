import { useWatch } from 'react-hook-form'
import { activityOptions } from '../../../shared/activity/activity'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { pointFromStrings, pointToStrings } from '../../../shared/geo/syria'
import { Button, CheckboxField, SelectField, Stack, TextField } from '../../../shared/ui'
import { useInterests } from '../../catalog/hooks/useCatalog'
import { PointField } from '../../map/components/PointField'
import type { ServiceTemplate } from '../../templates/types'
import { useGovernorates } from '../../places/hooks/usePlaces'
import { useServiceForm } from '../hooks/useProviderServices'
import { pricingUnitLabels, pricingUnits, type ProviderService } from '../types'
import { TemplateFieldInput } from './TemplateFieldInput'
import { TreatmentPhasesFields } from './TreatmentPhasesFields'
import styles from './ServiceForm.module.css'

type ServiceFormProps = {
  template: ServiceTemplate
  service: ProviderService | null
  onSaved: (service: ProviderService) => void
}

export function ServiceForm({ template, service, onSaved }: ServiceFormProps) {
  const interests = useInterests()
  const governorates = useGovernorates()
  const { form, submit, isPending } = useServiceForm(template, service, onSaved)
  const { errors } = form.formState
  const fields = template.fields ?? []
  // Checkboxes come last so that related fields, such as two times, stay side by side.
  const orderedFields = [...fields.filter((field) => field.data_type !== 'boolean'), ...fields.filter((field) => field.data_type === 'boolean')]
  const [governorateId, latitude, longitude] = useWatch({ control: form.control, name: ['governorate_id', 'latitude', 'longitude'] })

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
          <SelectField
            label="مستوى النشاط (اختياري)"
            placeholder="غير محدد"
            options={activityOptions}
            error={errors.activity_level?.message}
            {...form.register('activity_level')}
          />
          <SelectField
            label="المحافظة"
            placeholder="اختر المحافظة"
            options={(governorates.data ?? []).map((governorate) => ({ value: governorate.id, label: governorate.name }))}
            error={errors.governorate_id?.message}
            {...form.register('governorate_id')}
            value={governorateId}
          />
        </Stack>

        <PointField
          label={template.requires_location ? 'الموقع *' : 'الموقع (اختياري)'}
          required={template.requires_location}
          value={pointFromStrings(latitude, longitude)}
          error={errors.latitude?.message ?? errors.longitude?.message}
          onChange={(point) => {
            const values = pointToStrings(point)
            form.setValue('latitude', values.latitude, { shouldDirty: true, shouldValidate: form.formState.isSubmitted })
            form.setValue('longitude', values.longitude, { shouldDirty: true })
          }}
        />

        {template.requires_treatment && <TreatmentPhasesFields control={form.control} register={form.register} errors={errors} />}

        {fields.length > 0 && (
          <fieldset>
            <legend>بيانات القالب: {template.name}</legend>
            <div className={styles.fields}>
              {orderedFields.map((field) => (
                <TemplateFieldInput
                  key={field.id}
                  field={field}
                  registration={form.register(`values.${field.field_key}`)}
                  error={errors.values?.[field.field_key]?.message}
                />
              ))}
            </div>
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
