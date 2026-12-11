import type { ComplaintStatus, ComplaintType } from '../complaints/types'

export type AdminComplaint = {
  id: number
  type: ComplaintType
  user: { id: number; name: string; email: string }
  /** null for a complaint about the provider. */
  service: { id: number; name: string; is_visible: boolean } | null
  provider: { id: number; user_id: number; email: string; name: string; account_status: string }
  reason: { id: number; label: string }
  text: string
  status: ComplaintStatus
  admin_note: string | null
  handled_by_name: string | null
  created_at: string
  updated_at: string
}

export type ComplaintFilters = { status: ComplaintStatus | ''; providerId: number | null }

export type CloseComplaintInput = { status: Exclude<ComplaintStatus, 'open'>; admin_note: string | null }
