import { Link } from 'react-router'
import { Card, QueryState, Stack, Table, type Column } from '../../../shared/ui'
import { BookingStatusBadge } from '../../bookings/components/BookingStatusBadge'
import type { Booking } from '../../bookings/types'
import { useLatestProviderBookings } from '../../provider-bookings/hooks/useProviderBookings'
import styles from './LatestBookings.module.css'

const columns: Column<Booking>[] = [
  { header: 'السائح', cell: (booking) => booking.customer?.name },
  { header: 'الخدمة', cell: (booking) => <Link to={`/provider/bookings/${booking.id}`}>{booking.service.name}</Link> },
  { header: 'الموعد', nowrap: true, cell: (booking) => `${booking.start_date} → ${booking.end_date}` },
  { header: 'المرجع', nowrap: true, cell: (booking) => booking.external_reference ?? '—' },
  { header: 'الحالة', nowrap: true, cell: (booking) => <BookingStatusBadge status={booking.status} /> },
]

export function LatestBookings() {
  const bookings = useLatestProviderBookings(5)

  return (
    <Card>
      <Stack gap={3}>
        <div className={styles.heading}>
          <h2>آخر طلبات الحجز</h2>
          <Link to="/provider/bookings">عرض الكل</Link>
        </div>
        <QueryState isPending={bookings.isPending} error={bookings.error} isEmpty={bookings.data?.length === 0} emptyMessage="لا توجد حجوزات بعد.">
          <Table columns={columns} rows={bookings.data ?? []} rowKey={(booking) => booking.id} />
        </QueryState>
      </Stack>
    </Card>
  )
}
