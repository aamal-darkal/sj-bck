import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextAreaField } from '../../../shared/ui'
import { useCloseComplaintForm } from '../hooks/useAdminComplaints'
import type { AdminComplaint } from '../types'

const outcomes = [
  { value: 'resolved', label: 'تمت المعالجة' },
  { value: 'rejected', label: 'مرفوضة' },
]

/** Resolve or reject an open complaint; the note is shown to the tourist. */
export function CloseComplaintForm({ complaint }: { complaint: AdminComplaint }) {
  const { form, submit, isPending } = useCloseComplaintForm(complaint)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="إغلاق الشكوى">
      <Stack gap={3}>
        <h2>إغلاق الشكوى</h2>
        <FormRootError errors={errors} />
        <SelectField label="النتيجة" placeholder="اختر" options={outcomes} error={errors.status?.message} {...form.register('status')} />
        <TextAreaField
          label="ملاحظة للسائح (تظهر له)"
          hint="يقرأ السائح هذه الملاحظة في صفحة شكاواه وفي الإشعار. مطلوبة عند الرفض."
          rows={4}
          maxLength={1000}
          error={errors.admin_note?.message}
          {...form.register('admin_note')}
        />
        <Stack direction="row">
          <Button type="submit" loading={isPending}>
            حفظ وإغلاق الشكوى
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}
