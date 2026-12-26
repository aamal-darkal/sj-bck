import { describe, expect, it } from 'vitest'
import { formatRatingsCount } from './formatRating'

describe('formatRatingsCount', () => {
  it('writes the number of ratings in words', () => {
    expect(formatRatingsCount(1)).toBe('تقييم واحد')
    expect(formatRatingsCount(2)).toBe('تقييمان')
    expect(formatRatingsCount(3)).toBe('3 تقييمات')
    expect(formatRatingsCount(11)).toBe('11 تقييماً')
    expect(formatRatingsCount(100)).toBe('100 تقييم')
  })
})
