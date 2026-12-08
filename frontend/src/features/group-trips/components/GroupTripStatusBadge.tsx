import { Badge } from '../../../shared/ui'
import { groupTripStatusLabels, groupTripStatusTones, type GroupTripStatus } from '../types'

export function GroupTripStatusBadge({ status }: { status: GroupTripStatus }) {
  return <Badge tone={groupTripStatusTones[status]}>{groupTripStatusLabels[status]}</Badge>
}
