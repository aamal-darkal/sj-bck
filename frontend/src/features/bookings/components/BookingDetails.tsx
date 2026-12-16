import { Fragment } from 'react'
import { Stack } from '../../../shared/ui'
import { formatAnswer } from '../../../shared/forms/bookingFields'
import { formatDateTime } from '../../../shared/utils/formatDate'
import { bookingStatusLabels, historySourceLabels, type Booking } from '../types'
import { BookingStatusBadge } from './BookingStatusBadge'

/** A booking's details and status history, shared by the tourist and provider pages. */
export function BookingDetails({ booking }: { booking: Booking }) {
  return (
    <Stack gap={4}>
      <Stack direction="row" gap={2} align="center">
        <strong>الحالة:</strong>
        <BookingStatusBadge status={booking.status} />
      </Stack>
      <dl>
        <dt>الخدمة</dt>
        <dd>
          {booking.service.name} — {booking.service.provider_name}
        </dd>
        <dt>التاريخ</dt>
        <dd>
          من {booking.start_date} إلى {booking.end_date}
        </dd>
        <dt>عدد الأشخاص</dt>
        <dd>{booking.persons}</dd>
        <dt>السعر التقديري</dt>
        <dd>{Number(booking.quoted_price)} $</dd>
        {booking.answers?.map((answer) => (
          <Fragment key={answer.key}>
            <dt>{answer.label}</dt>
            <dd>{formatAnswer(answer)}</dd>
          </Fragment>
        ))}
        {booking.external_reference && (
          <>
            <dt>رقم الحجز لدى المزوّد</dt>
            <dd>{booking.external_reference}</dd>
          </>
        )}
        {booking.customer && (
          <>
            <dt>السائح</dt>
            <dd>
              {booking.customer.name} — {booking.customer.email}
            </dd>
          </>
        )}
      </dl>
      {booking.history && booking.history.length > 0 && (
        <section aria-label="سجل الحالة">
          <h2>سجل الحالة</h2>
          <ol>
            {booking.history.map((entry, index) => (
              <li key={`${entry.created_at}-${index}`}>
                {formatDateTime(entry.created_at)}: {bookingStatusLabels[entry.to_status]} ({historySourceLabels[entry.source]})
              </li>
            ))}
          </ol>
        </section>
      )}
    </Stack>
  )
}
