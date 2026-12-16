import { useState } from 'react'
import { errorMessage } from '../../../shared/api/ApiError'
import { BookingAnswerFields } from '../../../shared/forms/BookingAnswerFields'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, ConfirmButton, QueryState, SelectField, Stack, Table, TextField, type Column } from '../../../shared/ui'
import { BookingStatusBadge } from '../../bookings/components/BookingStatusBadge'
import type { Booking } from '../../bookings/types'
import type { GroupTrip } from '../../group-trips/types'
import { useBookableServices, useCancelTripBooking, useTripBookingForm, useTripBookings } from '../hooks/useOfficeGroupTrips'
import { perNightWarning } from '../types'

function TripBookingForm({ trip, onDone }: { trip: GroupTrip; onDone: () => void }) {
  const services = useBookableServices()
  const { form, submit, isPending, fields } = useTripBookingForm(trip, services.query.data ?? [], onDone)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate aria-label="حجز خدمة للرحلة">
      <Stack gap={3}>
        <Alert tone="warning">{perNightWarning}</Alert>
        <FormRootError errors={errors} />
        <TextField label="بحث عن خدمة" value={services.search} onChange={(event) => services.setSearch(event.target.value)} />
        <SelectField
          label="الخدمة"
          placeholder="اختر خدمة قابلة للحجز"
          error={errors.service_id?.message}
          options={(services.query.data ?? []).map((service) => ({
            value: service.id,
            label: `${service.name}${service.provider_name ? ` — ${service.provider_name}` : ''}`,
          }))}
          {...form.register('service_id')}
        />
        <Stack direction="row" gap={3} align="start">
          <TextField label="من تاريخ" type="date" min={trip.start_date} max={trip.end_date} error={errors.start_date?.message} {...form.register('start_date')} />
          <TextField label="إلى تاريخ" type="date" min={trip.start_date} max={trip.end_date} error={errors.end_date?.message} {...form.register('end_date')} />
          <TextField label="عدد الأشخاص" type="number" min={1} max={500} error={errors.persons?.message} {...form.register('persons')} />
        </Stack>
        <BookingAnswerFields
          fields={fields}
          register={(name) => form.register(name)}
          errors={Object.fromEntries(Object.entries(errors.answers ?? {}).map(([key, error]) => [key, error?.message]))}
        />
        <Stack direction="row" gap={2}>
          <Button type="submit" loading={isPending}>
            إرسال طلب الحجز
          </Button>
          <Button variant="secondary" onClick={onDone}>
            إغلاق
          </Button>
        </Stack>
      </Stack>
    </form>
  )
}

/** Bookings the office made at other providers for this trip, with one form to add another. */
export function TripBookings({ trip }: { trip: GroupTrip }) {
  const [adding, setAdding] = useState(false)
  const bookings = useTripBookings(trip.id)
  const cancel = useCancelTripBooking(trip.id)

  const columns: Column<Booking>[] = [
    { header: 'الخدمة', cell: (booking) => booking.service.name },
    { header: 'المزوّد', cell: (booking) => booking.service.provider_name },
    { header: 'التاريخ', cell: (booking) => `${booking.start_date} → ${booking.end_date}` },
    { header: 'الأشخاص', cell: (booking) => booking.persons },
    { header: 'السعر المقدّر', cell: (booking) => `${booking.quoted_price} $` },
    { header: 'الحالة', cell: (booking) => <BookingStatusBadge status={booking.status} /> },
    {
      header: 'الإجراء',
      cell: (booking) =>
        booking.can_cancel ? (
          <ConfirmButton
            loading={cancel.isPending && cancel.variables?.id === booking.id}
            message="إلغاء هذا الحجز؟"
            onConfirm={() => cancel.mutate(booking)}
          >
            إلغاء
          </ConfirmButton>
        ) : (
          (booking.status === 'confirmed' && booking.cancel_blocked_reason) || null
        ),
    },
  ]

  return (
    <section aria-label="حجوزات الرحلة">
      <Stack gap={3}>
        <h2>حجوزات الرحلة</h2>
        {cancel.isError && <Alert tone="danger">{errorMessage(cancel.error)}</Alert>}
        <QueryState isPending={bookings.isPending} error={bookings.error} isEmpty={bookings.data?.length === 0} emptyMessage="لم تحجز أي خدمة لهذه الرحلة بعد.">
          <Table columns={columns} rows={bookings.data ?? []} rowKey={(booking) => booking.id} />
        </QueryState>
        {trip.status !== 'cancelled' &&
          (adding ? (
            <Card>
              <TripBookingForm trip={trip} onDone={() => setAdding(false)} />
            </Card>
          ) : (
            <div>
              <Button onClick={() => setAdding(true)}>حجز خدمة للرحلة</Button>
            </div>
          ))}
      </Stack>
    </section>
  )
}
