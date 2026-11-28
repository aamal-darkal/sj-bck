import { Badge } from '../../../shared/ui'

/** Whether the account's email is verified; unverified accounts cannot use the platform yet. */
export function EmailVerifiedBadge({ verified }: { verified: boolean }) {
  return verified ? <Badge tone="success">البريد مؤكد</Badge> : <Badge tone="warning">البريد غير مؤكد</Badge>
}
