export type RatingTarget = { kind: 'place' | 'service'; id: number }

/** A rating as others see it: the author's first name only, and no comment once an admin hid it. */
export type PublicRating = {
  id: number
  stars: number
  comment: string | null
  comment_hidden: boolean
  author_first_name: string
  service?: { id: number; name: string }
  created_at: string
  updated_at: string
}

/** The tourist's own rating; the comment stays visible to its author even when hidden. */
export type OwnRating = {
  id: number
  stars: number
  comment: string | null
  hidden_by_admin: boolean
  created_at: string
  updated_at: string
}

/** Without `comment`, the saved comment is kept (the only option while an admin keeps it hidden). */
export type RatingInput = { stars: number; comment?: string | null }

export function targetPath(target: RatingTarget): string {
  return `/${target.kind === 'place' ? 'places' : 'services'}/${target.id}`
}
