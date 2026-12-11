import { weekdayLabels } from '../../../shared/utils/weekdays'
import type { PlaceHour } from '../types'

export function OpeningHours({ hours, isAlwaysOpen, label = 'ساعات الزيارة' }: { hours: PlaceHour[]; isAlwaysOpen: boolean; label?: string }) {
  if (isAlwaysOpen) {
    return <p>مفتوح دائماً.</p>
  }

  return (
    <ul aria-label={label}>
      {weekdayLabels.map((dayName, day) => {
        const shifts = hours.filter((hour) => hour.day_of_week === day)

        return (
          <li key={day}>
            {dayName}: {shifts.length === 0 ? 'مغلق' : shifts.map((shift) => `${shift.opens_at} – ${shift.closes_at}`).join('، ')}
          </li>
        )
      })}
    </ul>
  )
}
