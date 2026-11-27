import { Badge } from '../../../shared/ui'
import { bookingStatusLabels, bookingStatusTones, type BookingStatus } from '../types'

export function BookingStatusBadge({ status }: { status: BookingStatus }) {
  return <Badge tone={bookingStatusTones[status]}>{bookingStatusLabels[status]}</Badge>
}
