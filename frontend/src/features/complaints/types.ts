export type ComplaintStatus = 'open' | 'resolved' | 'rejected'

export const complaintStatusLabels: Record<ComplaintStatus, string> = {
  open: 'قيد المراجعة',
  resolved: 'تمت المعالجة',
  rejected: 'مرفوضة',
}

/** A complaint about a service as its author sees it; the admin note is written for the tourist. */
export type Complaint = {
  id: number
  service: { id: number; name: string }
  provider: { id: number; name: string }
  reason: { id: number; label: string }
  text: string
  status: ComplaintStatus
  admin_note: string | null
  created_at: string
  updated_at: string
}

export type ComplaintInput = { service_id: number; reason_id: number; text: string }
