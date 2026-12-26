import type { GroupTripRegistration } from './types'

function localToday(): string {
  const now = new Date()

  return [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-')
}

/** Trips that have not ended, soonest first, and ended ones, latest first. */
export function splitByDate(registrations: GroupTripRegistration[], today = localToday()) {
  const endDate = (registration: GroupTripRegistration) => registration.trip?.end_date ?? ''
  const startDate = (registration: GroupTripRegistration) => registration.trip?.start_date ?? ''

  return {
    upcoming: registrations.filter((registration) => endDate(registration) >= today).sort((a, b) => startDate(a).localeCompare(startDate(b))),
    past: registrations.filter((registration) => endDate(registration) < today).sort((a, b) => startDate(b).localeCompare(startDate(a))),
  }
}
