export const activityLevels = ['calm', 'normal', 'active'] as const

export type ActivityLevel = (typeof activityLevels)[number]

export const activityLabels: Record<ActivityLevel, string> = {
  calm: 'هادئ',
  normal: 'عادي',
  active: 'حركي',
}

export const activityOptions = activityLevels.map((level) => ({ value: level, label: activityLabels[level] }))

/** Consecutive days of a treatment and the most activity allowed in them (null = none at all). */
export type TreatmentPhase = {
  days: number
  max_activity: ActivityLevel | null
}

export const restLabel = 'ولا نشاط (راحة تامة)'

export const treatmentDays = (phases: TreatmentPhase[]): number => phases.reduce((total, phase) => total + phase.days, 0)
