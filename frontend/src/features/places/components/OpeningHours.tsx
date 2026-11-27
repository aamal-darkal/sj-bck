import { weekdayLabels } from '../../../shared/utils/weekdays'
import type { PlaceHour } from '../types'

export function OpeningHours({ hours, isAlwaysOpen }: { hours: PlaceHour[]; isAlwaysOpen: boolean }) {
  if (isAlwaysOpen) {
    return <p>مفتوح دائماً.</p>
  }

  return (
    <ul aria-label="ساعات الزيارة">
      {weekdayLabels.map((label, day) => {
        const shifts = hours.filter((hour) => hour.day_of_week === day)

        return (
          <li key={day}>
            {label}: {shifts.length === 0 ? 'مغلق' : shifts.map((shift) => `${shift.opens_at} – ${shift.closes_at}`).join('، ')}
          </li>
        )
      })}
    </ul>
  )
}
