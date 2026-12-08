import { errorMessage } from '../../../shared/api/ApiError'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, ConfirmButton, Stack, TextField } from '../../../shared/ui'
import { useMyRegistration, useRegistrationForm } from '../hooks/useGroupTrips'
import { maxPersonsPerRegistration, type GroupTrip } from '../types'

/** The tourist's registration for a trip: register, change the number of persons, or cancel. */
export function RegistrationPanel({ trip }: { trip: GroupTrip }) {
  const registrationQuery = useMyRegistration(trip.id, true)
  const registration = registrationQuery.data
  const { form, submit, isSaving, cancel } = useRegistrationForm(trip.id, registration)
  const { errors } = form.formState
  const editable = trip.status !== 'cancelled' && !trip.has_started
  const canRegister = trip.status === 'open'

  if (registrationQuery.isPending) {
    return <p role="status">جارٍ التحميل…</p>
  }

  if (!editable && !registration) {
    return null
  }

  return (
    <Card>
      <form onSubmit={submit} noValidate aria-label="التسجيل في الرحلة">
        <Stack gap={3}>
          <h2>{registration ? 'تسجيلك في الرحلة' : 'التسجيل في الرحلة'}</h2>
          {registration && (
            <p>
              مسجّل: {registration.persons} أشخاص × {registration.price_per_person} $ = {registration.total_price} $
            </p>
          )}
          {!registration && !canRegister && <Alert>التسجيل غير متاح حالياً في هذه الرحلة.</Alert>}
          {cancel.isError && <Alert tone="danger">{errorMessage(cancel.error)}</Alert>}
          <FormRootError errors={errors} />
          {editable && (registration || canRegister) && (
            <>
              <TextField label="عدد الأشخاص" type="number" min={1} max={maxPersonsPerRegistration} error={errors.persons?.message} {...form.register('persons')} />
              <Stack direction="row" gap={2}>
                <Button type="submit" loading={isSaving}>
                  {registration ? 'تحديث العدد' : 'تسجيل'}
                </Button>
                {registration && (
                  <ConfirmButton loading={cancel.isPending} message="إلغاء تسجيلك في هذه الرحلة؟" onConfirm={() => cancel.mutate()}>
                    إلغاء التسجيل
                  </ConfirmButton>
                )}
              </Stack>
              <p>يمكنك تعديل التسجيل أو إلغاؤه حتى اليوم السابق لبداية الرحلة. السعر للشخص بالدولار، ولا يتم أي دفع عبر المنصة.</p>
            </>
          )}
        </Stack>
      </form>
    </Card>
  )
}
