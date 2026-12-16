import { BookingAnswerFields } from '../../../shared/forms/BookingAnswerFields'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Button, Stack, TextField } from '../../../shared/ui'
import { useBookingForm } from '../hooks/useBookings'
import type { Booking, BookingDraft } from '../types'

type BookingFormProps = {
  draft: BookingDraft
  onBooked: (booking: Booking) => void
  onCancel: () => void
}

/** Review and send a booking request; the dates and people come pre-filled from the plan. */
export function BookingForm({ draft, onBooked, onCancel }: BookingFormProps) {
  const { form, submit, isPending } = useBookingForm(draft, onBooked)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="طلب حجز">
      <Stack gap={3}>
        <h3>طلب حجز: {draft.serviceName}</h3>
        <p>يُرسل الطلب إلى نظام الحجز لدى المزوّد، ولا يصبح الحجز مؤكداً إلا بعد تأكيده من المزوّد.</p>
        <FormRootError errors={errors} />
        <Stack direction="row" gap={3} align="start">
          <TextField label="من تاريخ" type="date" error={errors.start_date?.message} {...form.register('start_date')} />
          <TextField label="إلى تاريخ" type="date" error={errors.end_date?.message} {...form.register('end_date')} />
          <TextField label="عدد الأشخاص" type="number" min={1} max={50} error={errors.persons?.message} {...form.register('persons')} />
        </Stack>
        <BookingAnswerFields
          fields={draft.fields ?? []}
          register={(name) => form.register(name)}
          errors={Object.fromEntries(Object.entries(errors.answers ?? {}).map(([key, error]) => [key, error?.message]))}
        />
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            إرسال طلب الحجز
          </Button>
          <Button variant="secondary" onClick={onCancel}>
            إلغاء
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}
