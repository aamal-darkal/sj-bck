export type ComplaintStatus = 'open' | 'resolved' | 'rejected'

export const complaintStatusLabels: Record<ComplaintStatus, string> = {
  open: 'قيد المراجعة',
  resolved: 'تمت المعالجة',
  rejected: 'مرفوضة',
}

export type ComplaintType = 'service' | 'provider'

export const complaintTypeLabels: Record<ComplaintType, string> = {
  service: 'خدمة',
  provider: 'مزوّد',
}

export type ComplaintSubject = { id: number; name: string }

export type ComplaintTarget = { service_id: number } | { provider_id: number }

/** A complaint as its author sees it; the admin note is written for the tourist. */
export type Complaint = {
  id: number
  type: ComplaintType
  /** null for a complaint about the provider. */
  service: ComplaintSubject | null
  provider: { id: number; name: string }
  reason: { id: number; label: string }
  text: string
  status: ComplaintStatus
  admin_note: string | null
  created_at: string
  updated_at: string
}

export type ComplaintInput = ComplaintTarget & { reason_id: number; text: string }
