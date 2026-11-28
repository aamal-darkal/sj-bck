import type { ComplaintStatus } from '../complaints/types'

export type AdminComplaint = {
  id: number
  user: { id: number; name: string; email: string }
  service: { id: number; name: string; is_visible: boolean }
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
