import { useState } from 'react'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, SelectField, Stack, TextAreaField } from '../../../shared/ui'
import { useComplaintReasons } from '../../catalog/hooks/useCatalog'
import { useComplaintForm } from '../hooks/useComplaints'
import type { Complaint, ComplaintSubject, ComplaintType } from '../types'

type ComplaintFormProps = {
  /** At least one is given; with both, the tourist chooses what the complaint is about. */
  service?: ComplaintSubject
  provider?: ComplaintSubject
  onFiled: (complaint: Complaint) => void
  onCancel: () => void
}

/** A complaint about a service or its provider; it goes to the platform admin, not to the provider. */
export function ComplaintForm({ service, provider, onFiled, onCancel }: ComplaintFormProps) {
  const reasons = useComplaintReasons()
  const [about, setAbout] = useState<ComplaintType>(service ? 'service' : 'provider')
  const subject = (about === 'service' ? service : provider)!
  const { form, submit, isPending } = useComplaintForm(about === 'service' ? { service_id: subject.id } : { provider_id: subject.id }, onFiled)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="تقديم شكوى">
      <Stack gap={3}>
        <h3>شكوى عن: {subject.name}</h3>
        <p>تصل الشكوى إلى إدارة المنصة وحدها، وستجد ردّها في صفحة «شكاواي».</p>
        {service && provider && (
          <SelectField
            label="الشكوى على"
            options={[
              { value: 'service', label: 'هذه الخدمة' },
              { value: 'provider', label: `المزوّد «${provider.name}»` },
            ]}
            value={about}
            onChange={(event) => setAbout(event.target.value as ComplaintType)}
          />
        )}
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
