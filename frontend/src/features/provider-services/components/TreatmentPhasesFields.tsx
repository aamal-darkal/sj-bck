import { useFieldArray, useWatch, type Control, type FieldErrors, type UseFormRegister } from 'react-hook-form'
import { activityOptions, restLabel } from '../../../shared/activity/activity'
import { Alert, Button, SelectField, Stack, TextField } from '../../../shared/ui'
import { emptyPhase, maxPhases, noActivity, type ServiceFormValues } from '../serviceSchema'

type TreatmentPhasesFieldsProps = {
  control: Control<ServiceFormValues>
  register: UseFormRegister<ServiceFormValues>
  errors: FieldErrors<ServiceFormValues>
}

export function TreatmentPhasesFields({ control, register, errors }: TreatmentPhasesFieldsProps) {
  const { fields, append, remove } = useFieldArray({ control, name: 'treatment_phases' })
  const phases = useWatch({ control, name: 'treatment_phases' })
  const total = phases.reduce((days, phase) => days + (Number(phase.days) || 0), 0)

  return (
    <fieldset>
      <legend>فترة العلاج *</legend>
      <Stack gap={3}>
        <p>العلاج فترة واحدة متواصلة تبدأ من يوم العلاج الأول. قسّمها إلى مراحل إذا تغيّر النشاط المسموح للمريض خلالها.</p>
        <Alert>أدخل أسوأ حالة متوقعة (أطول مدة وأقل نشاط)، حتى لا يحجز السائح أماكن أو خدمات لا يستطيع حضورها.</Alert>
        {fields.map((field, index) => (
          <div key={field.id} role="group" aria-label={`المرحلة ${index + 1}`}>
            <strong>المرحلة {index + 1}</strong>
            <Stack direction="row" gap={3} align="end">
              <TextField
                label="عدد الأيام *"
                inputMode="numeric"
                error={errors.treatment_phases?.[index]?.days?.message}
                {...register(`treatment_phases.${index}.days`)}
              />
              <SelectField
                label="أعلى نشاط مسموح *"
                placeholder="اختر"
                options={[{ value: noActivity, label: restLabel }, ...activityOptions]}
                error={errors.treatment_phases?.[index]?.max_activity?.message}
                {...register(`treatment_phases.${index}.max_activity`)}
              />
              {fields.length > 1 && (
                <Button variant="secondary" aria-label={`حذف المرحلة ${index + 1}`} onClick={() => remove(index)}>
                  حذف
                </Button>
              )}
            </Stack>
          </div>
        ))}
        <Stack direction="row" gap={3} align="center">
          {fields.length < maxPhases && (
            <Button variant="secondary" onClick={() => append(emptyPhase)}>
              إضافة مرحلة
            </Button>
          )}
          <span>مجموع أيام العلاج: {total}</span>
        </Stack>
      </Stack>
    </fieldset>
  )
}
