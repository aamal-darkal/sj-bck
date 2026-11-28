export type AdminRating = {
  id: number
  stars: number
  comment: string
  is_hidden: boolean
  hidden_at: string | null
  hidden_by_name: string | null
  user: { id: number; name: string }
  target: { type: 'place' | 'service'; id: number; name: string | null; provider_name?: string | null }
  created_at: string
  updated_at: string
}

export type HiddenFilter = '' | '0' | '1'
