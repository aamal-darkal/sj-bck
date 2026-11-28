/** The average stars with the number of ratings, or a note when nothing is rated yet (never a 0-star score). */
export function formatRating(average: string | null, count: number): string {
  return average === null ? 'لا توجد تقييمات' : `★ ${average} (${count})`
}
