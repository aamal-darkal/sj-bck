import { Link, useParams } from 'react-router'
import { LinkButton, Page, Pagination, QueryState, SelectField, Stack, Table, type Column } from '../../../shared/ui'
import { BookingDetails } from '../../bookings/components/BookingDetails'
import { BookingStatusBadge } from '../../bookings/components/BookingStatusBadge'
import { bookingStatusLabels, type Booking, type BookingStatus } from '../../bookings/types'
import { useProviderBooking, useProviderBookings } from '../hooks/useProviderBookings'

export function ProviderBookingsPage() {
  const { query, status, goToPage, filterByStatus } = useProviderBookings()
  const bookings = query.data?.data ?? []

  const columns: Column<Booking>[] = [
    { header: 'الخدمة', cell: (booking) => <Link to={String(booking.id)}>{booking.service.name}</Link> },
    { header: 'السائح', cell: (booking) => booking.customer?.name },
    { header: 'التاريخ', nowrap: true, cell: (booking) => `${booking.start_date} → ${booking.end_date}` },
    { header: 'الأشخاص', cell: (booking) => booking.persons },
    { header: 'المرجع', cell: (booking) => booking.external_reference ?? '—' },
    { header: 'الحالة', cell: (booking) => <BookingStatusBadge status={booking.status} /> },
  ]

  return (
    <Page title="الحجوزات" info="طلبات الحجز على خدماتك وحالتها. تصل الطلبات إلى نظام الحجز لديك، وفيه تؤكّدها أو ترفضها؛ تعرض هذه الصفحة حالتها في المنصة.">
      <Stack gap={3}>
        <SelectField
          label="الحالة"
          placeholder="كل الحالات"
          value={status}
          onChange={(event) => filterByStatus(event.target.value as BookingStatus | '')}
          options={(Object.keys(bookingStatusLabels) as BookingStatus[]).map((value) => ({ value, label: bookingStatusLabels[value] }))}
        />
        <QueryState isPending={query.isPending} error={query.error} isEmpty={bookings.length === 0} emptyMessage="لا توجد حجوزات.">
          <Table columns={columns} rows={bookings} rowKey={(booking) => booking.id} />
          {query.data && <Pagination meta={query.data.meta} onPageChange={goToPage} />}
        </QueryState>
      </Stack>
    </Page>
  )
}

export function ProviderBookingPage() {
  const booking = useProviderBooking(Number(useParams().bookingId))

  return (
    <Page title={booking.data ? `حجز ${booking.data.service.name}` : 'الحجز'} actions={
        <LinkButton to="/provider/bookings" variant="secondary">
          الحجوزات
        </LinkButton>
      }>
      <QueryState isPending={booking.isPending} error={booking.error}>
        {booking.data && <BookingDetails booking={booking.data} />}
      </QueryState>
    </Page>
  )
}
