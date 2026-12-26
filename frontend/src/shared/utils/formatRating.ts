const countForms: Partial<Record<Intl.LDMLPluralRule, (count: number) => string>> = {
  one: () => 'تقييم واحد',
  two: () => 'تقييمان',
  few: (count) => `${count} تقييمات`,
  many: (count) => `${count} تقييماً`,
}
const plural = new Intl.PluralRules('ar')

/** The number of ratings in words. */
export function formatRatingsCount(count: number): string {
  return countForms[plural.select(count)]?.(count) ?? `${count} تقييم`
}

export function formatAverage(average: string): string {
  return Number(average).toFixed(1)
}

export function formatRating(average: string | null, count: number): string {
  return average === null ? 'لا توجد تقييمات' : `★ ${average} (${count})`
}
