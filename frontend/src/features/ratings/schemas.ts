import { z } from 'zod'
import type { OwnRating, RatingInput } from './types'

export const ratingSchema = z.object({
  stars: z.string().regex(/^[1-5]$/, 'اختر عدد النجوم.'),
  comment: z.string().max(1000, 'التعليق 1000 حرف على الأكثر.').optional(),
})

export type RatingValues = z.infer<typeof ratingSchema>

export function ratingToValues(rating: OwnRating | null): RatingValues {
  return { stars: rating ? String(rating.stars) : '', comment: rating?.comment ?? '' }
}

export function valuesToRatingInput(values: RatingValues, keepComment: boolean): RatingInput {
  if (keepComment) {
    return { stars: Number(values.stars) }
  }

  const comment = (values.comment ?? '').trim()

  return { stars: Number(values.stars), comment: comment === '' ? null : comment }
}
