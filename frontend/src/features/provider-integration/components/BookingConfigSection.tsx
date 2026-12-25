import { useFieldArray } from 'react-hook-form'
import { errorMessage } from '../../../shared/api/ApiError'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, CheckboxField, ConfirmButton, InfoHeading, QueryState, SelectField, Stack, TextAreaField, TextField } from '../../../shared/ui'
import { useBookingConfig, useBookingConfigForm, useDeleteBookingConfig } from '../hooks/useIntegration'
import {
  bookingFieldTypeLabels,
  bookingFieldTypes,
  createMethods,
  MAX_BOOKING_FIELDS,
  requestFieldLabels,
  requestFields,
  responseFieldTypeLabels,
  responseFieldTypes,
  type BookingConfig,
} from '../types'

function BookingConfigForm({ serviceId, config }: { serviceId: number; config: BookingConfig | null }) {
  const { form, submit, isPending, savedAt } = useBookingConfigForm(serviceId, config)
  const remove = useDeleteBookingConfig(serviceId)
  const extra = useFieldArray({ control: form.control, name: 'response_fields' })
  const askFor = useFieldArray({ control: form.control, name: 'booking_fields' })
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
          <legend>بيانات إضافية تطلبها من السائح عند الحجز</legend>
          <Stack gap={3}>
            <p>تظهر هذه الحقول للسائح في نموذج الحجز وتُرسل إلى نظامك باسم المفتاح نفسه، إلى جانب الحقول أعلاه. لا تطلب بيانات شخصية حساسة لا تحتاجها.</p>
            {askFor.fields.map((field, index) => {
              const fieldErrors = errors.booking_fields?.[index]

              return (
                <Card key={field.id}>
                  <Stack gap={2}>
                    <Stack direction="row" gap={2} align="start">
                      <TextField label={`مفتاح حقل الحجز ${index + 1}`} dir="ltr" error={fieldErrors?.key?.message} {...form.register(`booking_fields.${index}.key`)} />
                      <TextField label={`عنوان حقل الحجز ${index + 1}`} error={fieldErrors?.label?.message} {...form.register(`booking_fields.${index}.label`)} />
                      <SelectField
                        label={`نوع حقل الحجز ${index + 1}`}
                        options={bookingFieldTypes.map((type) => ({ value: type, label: bookingFieldTypeLabels[type] }))}
                        {...form.register(`booking_fields.${index}.type`)}
                      />
                    </Stack>
                    {form.watch(`booking_fields.${index}.type`) === 'select' && (
                      <TextAreaField
                        label={`خيارات حقل الحجز ${index + 1}`}
                        hint="خيار في كل سطر"
                        error={fieldErrors?.options_text?.message}
                        {...form.register(`booking_fields.${index}.options_text`)}
                      />
                    )}
                    <CheckboxField label={`إلزامي (حقل الحجز ${index + 1})`} {...form.register(`booking_fields.${index}.required`)} />
                    <div>
                      <Button variant="secondary" onClick={() => askFor.remove(index)}>
                        إزالة حقل الحجز {index + 1}
                      </Button>
                    </div>
                  </Stack>
                </Card>
              )
            })}
            {errors.booking_fields?.message && <Alert tone="danger">{errors.booking_fields.message}</Alert>}
            {errors.booking_fields?.root?.message && <Alert tone="danger">{errors.booking_fields.root.message}</Alert>}
            {askFor.fields.length < MAX_BOOKING_FIELDS && (
              <div>
                <Button variant="secondary" onClick={() => askFor.append({ key: '', label: '', type: 'text', required: false, options_text: '' })}>
                  إضافة حقل للحجز
                </Button>
              </div>
            )}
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
          <InfoHeading info="حدّد كيف يُنشأ الحجز لهذه الخدمة في نظامك. يظهر زر الحجز للسياح بعد حفظ هذه الإعدادات وإعدادات ربط الحجز.">
            <h2>الحجز عبر المنصة</h2>
          </InfoHeading>
          <QueryState isPending={config.isPending} error={config.error}>
            <BookingConfigForm key={config.dataUpdatedAt} serviceId={serviceId} config={config.data ?? null} />
          </QueryState>
        </Stack>
      </section>
    </Card>
  )
}
