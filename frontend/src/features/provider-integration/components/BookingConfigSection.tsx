import { useFieldArray } from 'react-hook-form'
import { errorMessage } from '../../../shared/api/ApiError'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, CheckboxField, ConfirmButton, QueryState, SelectField, Stack, TextField } from '../../../shared/ui'
import { useBookingConfig, useBookingConfigForm, useDeleteBookingConfig } from '../hooks/useIntegration'
import { createMethods, requestFieldLabels, requestFields, responseFieldTypeLabels, responseFieldTypes, type BookingConfig } from '../types'

function BookingConfigForm({ serviceId, config }: { serviceId: number; config: BookingConfig | null }) {
  const { form, submit, isPending, savedAt } = useBookingConfigForm(serviceId, config)
  const remove = useDeleteBookingConfig(serviceId)
  const extra = useFieldArray({ control: form.control, name: 'response_fields' })
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="إعدادات حجز الخدمة">
      <Stack gap={3}>
        <FormRootError errors={errors} />
        {savedAt && <Alert tone="success">تم حفظ إعدادات الحجز.</Alert>}
        {remove.isError && <Alert tone="danger">{errorMessage(remove.error)}</Alert>}
        <Stack direction="row" gap={3} align="start">
          <TextField label="مسار إنشاء الحجز" dir="ltr" placeholder="/services/room/bookings" error={errors.create_path?.message} {...form.register('create_path')} />
          <SelectField label="طريقة الإرسال" options={createMethods.map((method) => ({ value: method, label: method }))} {...form.register('http_method')} />
        </Stack>
        <fieldset>
          <legend>الحقول التي يحتاجها نظامك</legend>
          <Stack gap={2}>
            {requestFields.map((field) => (
              <CheckboxField key={field} label={requestFieldLabels[field]} value={field} {...form.register('request_fields')} />
            ))}
            {errors.request_fields?.message && <Alert tone="danger">{errors.request_fields.message}</Alert>}
          </Stack>
        </fieldset>
        <fieldset>
          <legend>حقول إضافية في الرد (الرقم المرجعي reference والحالة status مطلوبان دائماً)</legend>
          <Stack gap={2}>
            {extra.fields.map((field, index) => (
              <Stack key={field.id} direction="row" gap={2} align="start">
                <TextField label={`اسم الحقل ${index + 1}`} dir="ltr" error={errors.response_fields?.[index]?.name?.message} {...form.register(`response_fields.${index}.name`)} />
                <SelectField
                  label={`نوع الحقل ${index + 1}`}
                  options={responseFieldTypes.map((type) => ({ value: type, label: responseFieldTypeLabels[type] }))}
                  {...form.register(`response_fields.${index}.type`)}
                />
                <Button variant="secondary" onClick={() => extra.remove(index)}>
                  إزالة الحقل
                </Button>
              </Stack>
            ))}
            {extra.fields.length < 10 && (
              <Button variant="secondary" onClick={() => extra.append({ name: '', type: 'string' })}>
                إضافة حقل
              </Button>
            )}
          </Stack>
        </fieldset>
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            حفظ إعدادات الحجز
          </Button>
          {config && (
            <ConfirmButton loading={remove.isPending} message="إيقاف الحجز عبر المنصة لهذه الخدمة؟" onConfirm={() => remove.mutate()}>
              إيقاف الحجز لهذه الخدمة
            </ConfirmButton>
          )}
        </Stack>
      </Stack>
    </form>
  )
}

/** The service editor's booking settings; the service becomes bookable once the provider's integration is saved too. */
export function BookingConfigSection({ serviceId }: { serviceId: number }) {
  const config = useBookingConfig(serviceId)

  return (
    <Card>
      <section aria-label="الحجز عبر المنصة">
        <Stack gap={3}>
          <h2>الحجز عبر المنصة</h2>
          <p>حدّد كيف يُنشأ الحجز لهذه الخدمة في نظامك. يظهر زر الحجز للسياح بعد حفظ هذه الإعدادات وإعدادات ربط الحجز.</p>
          <QueryState isPending={config.isPending} error={config.error}>
            <BookingConfigForm key={config.dataUpdatedAt} serviceId={serviceId} config={config.data ?? null} />
          </QueryState>
        </Stack>
      </section>
    </Card>
  )
}
