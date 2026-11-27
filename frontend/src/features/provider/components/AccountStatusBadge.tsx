import { Badge } from '../../../shared/ui'
import type { AccountStatus } from '../../auth/types'

const labels: Record<AccountStatus, string> = {
  pending: 'قيد المراجعة',
  approved: 'مقبول',
  rejected: 'مرفوض',
}

const tones = { pending: 'warning', approved: 'success', rejected: 'danger' } as const

export function AccountStatusBadge({ status }: { status: AccountStatus }) {
  return <Badge tone={tones[status]}>{labels[status]}</Badge>
}
