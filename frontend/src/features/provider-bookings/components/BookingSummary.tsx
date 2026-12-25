import { InfoHeading, QueryState, Stack, Stat, StatGrid } from '../../../shared/ui'
import { bookingStatusLabels, type BookingStatus } from '../../bookings/types'
import { useProviderBookingSummary } from '../hooks/useProviderBookings'

const statuses = Object.keys(bookingStatusLabels) as BookingStatus[]

/** Booking counts of the provider's own services; each status links to the bookings list filtered by it. */
export function BookingSummary() {
  const summary = useProviderBookingSummary()
  const data = summary.data

  return (
    <Stack gap={3}>
      <InfoHeading info="«مؤكّدة قادمة» حجوزات مؤكّدة تبدأ اليوم أو بعده، واليوم محسوب بالتوقيت العالمي (UTC).">
        <h2>حجوزات خدماتي</h2>
      </InfoHeading>
      <QueryState isPending={summary.isPending} error={summary.error}>
        {data && (
          <Stack gap={3}>
            <StatGrid title="ملخص الحجوزات">
              <Stat label="كل الحجوزات" value={data.total} to="/provider/bookings" />
              <Stat label="مؤكّدة قادمة" value={data.upcoming_confirmed} to="/provider/bookings?status=confirmed" />
              <Stat label="أُنشئت في آخر 30 يومًا" value={data.last_30_days} />
            </StatGrid>
            <StatGrid title="الحجوزات حسب الحالة">
              {statuses.map((status) => (
                <Stat key={status} label={bookingStatusLabels[status]} value={data.by_status[status]} to={`/provider/bookings?status=${status}`} />
              ))}
            </StatGrid>
          </Stack>
        )}
      </QueryState>
    </Stack>
  )
}
