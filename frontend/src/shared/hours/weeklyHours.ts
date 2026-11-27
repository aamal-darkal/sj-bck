import { z } from 'zod'

export type WeeklyHour = {
  day_of_week: number
  opens_at: string
  closes_at: string
}

const time = z.string().regex(/^\d{2}:\d{2}$/, 'أدخل وقتاً صحيحاً.')

const dayShape = z.object({
  open: z.boolean(),
  shifts: z.array(z.object({ opens_at: time, closes_at: time })).max(2),
})

export type DayHours = z.infer<typeof dayShape>

/** One entry per weekday (0 = Saturday … 6 = Friday); an open day has one or two shifts that do not overlap. */
export const weeklyDaysSchema = z.array(dayShape).superRefine((days, context) => {
  days.forEach((day, dayIndex) => {
    if (!day.open) {
      return
    }

    day.shifts.forEach((shift, shiftIndex) => {
      if (shift.closes_at <= shift.opens_at) {
        context.addIssue({ code: 'custom', path: [dayIndex, 'shifts', shiftIndex, 'closes_at'], message: 'يجب أن يكون وقت الإغلاق بعد وقت الفتح.' })
      }
    })

    const [first, second] = day.shifts

    if (first && second && first.opens_at < second.closes_at && second.opens_at < first.closes_at) {
      context.addIssue({ code: 'custom', path: [dayIndex, 'shifts', 1, 'opens_at'], message: 'تتداخل الفترتان في اليوم نفسه.' })
    }
  })
})

export function hoursToDays(hours: WeeklyHour[]): DayHours[] {
  return Array.from({ length: 7 }, (_, day) => {
    const shifts = hours.filter((hour) => hour.day_of_week === day).map(({ opens_at, closes_at }) => ({ opens_at, closes_at }))

    return { open: shifts.length > 0, shifts: shifts.length > 0 ? shifts : [{ opens_at: '09:00', closes_at: '17:00' }] }
  })
}

/** The API's hour list, and for each of its rows the "days" path it came from (to place server errors). */
export function daysToHours(days: DayHours[]): { hours: WeeklyHour[]; paths: string[] } {
  const hours: WeeklyHour[] = []
  const paths: string[] = []

  days.forEach((day, dayIndex) => {
    if (!day.open) {
      return
    }

    day.shifts.forEach((shift, shiftIndex) => {
      hours.push({ day_of_week: dayIndex, ...shift })
      paths.push(`days.${dayIndex}.shifts.${shiftIndex}`)
    })
  })

  return { hours, paths }
}

/** Maps a server error key such as "hours.3.opens_at" to the form path of that row, or null if it is not a row error. */
export function hoursErrorPath(field: string, paths: string[]): string | null {
  const match = /^hours\.(\d+)\.(\w+)$/.exec(field)

  return match && paths[Number(match[1])] ? `${paths[Number(match[1])]}.${match[2]}` : null
}
