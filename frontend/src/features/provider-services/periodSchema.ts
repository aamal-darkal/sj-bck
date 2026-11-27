import { z } from 'zod'
import type { PeriodInput } from './api/providerServicesApi'
import type { ServicePeriod } from './types'

export const scheduleTypes = ['weekly', 'dated', 'weekly_dated'] as const

export const scheduleTypeLabels: Record<(typeof scheduleTypes)[number], string> = {
  weekly: 'كل أسبوع',
  dated: 'فترة بتاريخ محدد',
  weekly_dated: 'كل أسبوع ضمن فترة',
}

const time = z.string().regex(/^\d{2}:\d{2}$/, 'أدخل وقتاً صحيحاً.')

export const periodSchema = z
  .object({
    kind: z.enum(['commitment', 'free'], 'يرجى اختيار نوع الفترة.'),
    schedule: z.enum(scheduleTypes),
    day_of_week: z.string(),
    start_date: z.string(),
    end_date: z.string(),
    start_time: time,
    end_time: time,
    note: z.string().max(255, 'يجب ألا تتجاوز الملاحظة 255 حرفاً.'),
  })
  .superRefine((values, context) => {
    const weekly = values.schedule !== 'dated'
    const dated = values.schedule !== 'weekly'

    if (weekly && values.day_of_week === '') {
      context.addIssue({ code: 'custom', path: ['day_of_week'], message: 'يرجى اختيار اليوم.' })
    }

    if (dated && values.start_date === '') {
      context.addIssue({ code: 'custom', path: ['start_date'], message: 'يرجى تحديد تاريخ البداية.' })
    }

    if (dated && values.end_date === '') {
      context.addIssue({ code: 'custom', path: ['end_date'], message: 'يرجى تحديد تاريخ النهاية.' })
    }

    if (dated && values.start_date && values.end_date && values.end_date < values.start_date) {
      context.addIssue({ code: 'custom', path: ['end_date'], message: 'يجب ألا يسبق تاريخ النهاية تاريخ البداية.' })
    }

    if (values.end_time <= values.start_time) {
      context.addIssue({ code: 'custom', path: ['end_time'], message: 'يجب أن يكون وقت النهاية بعد وقت البداية.' })
    }
  })

export type PeriodValues = z.infer<typeof periodSchema>

export function periodToValues(period: ServicePeriod | null): PeriodValues {
  const schedule = !period || (period.day_of_week !== null && !period.start_date) ? 'weekly' : period.day_of_week === null ? 'dated' : 'weekly_dated'

  return {
    kind: period?.kind ?? 'commitment',
    schedule,
    day_of_week: period?.day_of_week?.toString() ?? '',
    start_date: period?.start_date ?? '',
    end_date: period?.end_date ?? '',
    start_time: period?.start_time ?? '',
    end_time: period?.end_time ?? '',
    note: period?.note ?? '',
  }
}

export function valuesToPeriodInput(values: PeriodValues): PeriodInput {
  const weekly = values.schedule !== 'dated'
  const dated = values.schedule !== 'weekly'

  return {
    kind: values.kind,
    day_of_week: weekly ? Number(values.day_of_week) : null,
    start_date: dated ? values.start_date : null,
    end_date: dated ? values.end_date : null,
    start_time: values.start_time,
    end_time: values.end_time,
    note: values.note.trim() || null,
  }
}
