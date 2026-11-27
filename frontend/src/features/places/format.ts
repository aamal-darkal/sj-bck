export function formatEntryPrice(price: string | null): string {
  return price === null || Number(price) === 0 ? 'دخول مجاني' : `الدخول ${Number(price)} $`
}

export function formatDuration(minutes: number | null): string | null {
  if (!minutes) {
    return null
  }

  const hours = Math.floor(minutes / 60)
  const rest = minutes % 60

  return [hours ? `${hours} ساعة` : null, rest ? `${rest} دقيقة` : null].filter(Boolean).join(' و')
}
