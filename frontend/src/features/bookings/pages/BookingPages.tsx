import { Link, useParams } from 'react-router'
import { errorMessage } from '../../../shared/api/ApiError'
import { Alert, ConfirmButton, LinkButton, Page, Pagination, QueryState, Table, type Column } from '../../../shared/ui'
import { BookingDetails } from '../components/BookingDetails'
import { BookingStatusBadge } from '../components/BookingStatusBadge'
import { useBooking, useBookings, useCancelBooking } from '../hooks/useBookings'
import type { Booking } from '../types'

export function MyBookingsPage() {
  const { query, goToPage } = useBookings()
  const bookings = query.data?.data ?? []

  const columns: Column<Booking>[] = [
    { header: 'الخدمة', cell: (booking) => <Link to={String(booking.id)}>{booking.service.name}</Link> },
    { header: 'المزوّد', cell: (booking) => booking.service.provider_name },
    { header: 'التاريخ', cell: (booking) => `${booking.start_date} → ${booking.end_date}` },
    { header: 'الحالة', cell: (booking) => <BookingStatusBadge status={booking.status} /> },
  ]

  return (
    <Page title="حجوزاتي" subtitle="تابع حالة طلباتك وألغِ ما لا تحتاجه.">
      <QueryState isPending={query.isPending} error={query.error} isEmpty={bookings.length === 0} emptyMessage="لم ترسل أي طلب حجز بعد.">
        <Table columns={columns} rows={bookings} rowKey={(booking) => booking.id} />
        {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
      </QueryState>
    </Page>
  )
}

export function BookingPage() {
  const booking = useBooking(Number(useParams().bookingId))
  const cancel = useCancelBooking()
  const data = booking.data

  return (
    <Page
      title={data ? `حجز ${data.service.name}` : 'الحجز'}
      actions={
        <>
          {data?.plan_id && (
            <LinkButton to={`/plans/${data.plan_id}`} variant="secondary">
              العودة إلى الخطة
            </LinkButton>
          )}
          <LinkButton to="/bookings" variant="secondary">
            حجوزاتي
          </LinkButton>
        </>
      }
    >
      <QueryState isPending={booking.isPending} error={booking.error}>
        {data && (
          <>
            {cancel.isError && <Alert tone="danger">{errorMessage(cancel.error)}</Alert>}
            {data.polling_stopped && (
              <Alert tone="warning">انتهى تاريخ الحجز دون ردّ نهائي من المزوّد، فتوقفت المنصة عن متابعة حالته. تواصل مع المزوّد مباشرة لمعرفة النتيجة.</Alert>
            )}
            {data.status === 'failed' && <Alert tone="danger">تعذّر إرسال الطلب إلى المزوّد بعد عدة محاولات. يمكنك إرسال طلب جديد.</Alert>}
            <BookingDetails booking={data} />
            {data.can_cancel ? (
              <ConfirmButton loading={cancel.isPending} message="إلغاء هذا الحجز؟" onConfirm={() => cancel.mutate(data)}>
                إلغاء الحجز
              </ConfirmButton>
            ) : (
              data.cancel_blocked_reason && data.status === 'confirmed' && <p>{data.cancel_blocked_reason}</p>
            )}
          </>
        )}
      </QueryState>
    </Page>
  )
}
