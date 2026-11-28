import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextAreaField } from '../../../shared/ui'
import { useComplaintReasons } from '../../catalog/hooks/useCatalog'
import { useComplaintForm } from '../hooks/useComplaints'
import type { Complaint } from '../types'

type ComplaintFormProps = {
  serviceId: number
  serviceName: string
  onFiled: (complaint: Complaint) => void
  onCancel: () => void
}

/** A complaint about the service; it goes to the platform admin, not to the provider. */
export function ComplaintForm({ serviceId, serviceName, onFiled, onCancel }: ComplaintFormProps) {
  const reasons = useComplaintReasons()
  const { form, submit, isPending } = useComplaintForm(serviceId, onFiled)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="تقديم شكوى">
      <Stack gap={3}>
        <h3>شكوى عن: {serviceName}</h3>
        <p>تصل الشكوى إلى إدارة المنصة وحدها، وستجد ردّها في صفحة «شكاواي».</p>
        <FormRootError errors={errors} />
        <SelectField
          label="سبب الشكوى"
          placeholder="اختر السبب"
          options={(reasons.data ?? []).map((reason) => ({ value: reason.id, label: reason.label }))}
          error={errors.reason_id?.message}
          {...form.register('reason_id')}
        />
        <TextAreaField label="نص الشكوى" rows={3} maxLength={255} hint="255 حرفاً على الأكثر." error={errors.text?.message} {...form.register('text')} />
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            إرسال الشكوى
          </Button>
          <Button variant="secondary" onClick={onCancel}>
            إلغاء
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}
