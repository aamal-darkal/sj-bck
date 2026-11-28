import { Badge } from '../../../shared/ui'
import { complaintStatusLabels, type ComplaintStatus } from '../types'

const tones = { open: 'warning', resolved: 'success', rejected: 'danger' } as const

export function ComplaintStatusBadge({ status }: { status: ComplaintStatus }) {
  return <Badge tone={tones[status]}>{complaintStatusLabels[status]}</Badge>
}
