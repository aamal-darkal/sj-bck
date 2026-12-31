import { activityLabels, restLabel, type TreatmentPhase } from './activity'

/** The phases with the treatment days they cover, counted from the day the treatment starts. */
export function TreatmentPhases({ phases }: { phases: TreatmentPhase[] }) {
  const firstDays = phases.map((_, index) => phases.slice(0, index).reduce((day, phase) => day + phase.days, 1))

  return (
    <ul aria-label="مراحل العلاج">
      {phases.map((phase, index) => {
        const first = firstDays[index]
        const last = first + phase.days - 1

        return (
          <li key={first}>
            {first === last ? `يوم العلاج ${first}` : `أيام العلاج ${first}–${last}`}: {phase.max_activity ? `نشاط ${activityLabels[phase.max_activity]} على الأكثر` : restLabel}
          </li>
        )
      })}
    </ul>
  )
}
