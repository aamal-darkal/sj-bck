import { z } from 'zod'
import type { BookingInput } from './api/bookingsApi'
import type { BookingDraft } from './types'

const date = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'اختر تاريخاً.')

export const bookingSchema = z
  .object({
    start_date: date,
    end_date: date,
    persons: z.string().regex(/^\d+$/, 'أدخل عدد الأشخاص.').refine((value) => Number(value) >= 1 && Number(value) <= 50, 'عدد الأشخاص من 1 إلى 50.'),
  })
  .refine((values) => values.end_date >= values.start_date, { path: ['end_date'], message: 'يجب ألا يسبق تاريخ النهاية تاريخ البداية.' })

export type BookingValues = z.infer<typeof bookingSchema>

export function draftToValues(draft: BookingDraft): BookingValues {
  return { start_date: draft.startDate, end_date: draft.endDate, persons: String(draft.persons) }
}

export function valuesToBookingInput(draft: BookingDraft, values: BookingValues): BookingInput {
  return {
    service_id: draft.serviceId,
    plan_item_id: draft.planItemId,
    ...(draft.planId ? { plan_id: draft.planId } : {}),
    ...(draft.createPlan ? { create_plan: true } : {}),
    start_date: values.start_date,
    end_date: values.end_date,
    persons: Number(values.persons),
  }
}

/** A calendar date ("2027-01-02") moved by whole days, without time zone shifts. */
export function addDays(value: string, days: number): string {
  const date = new Date(`${value}T00:00:00Z`)
  date.setUTCDate(date.getUTCDate() + days)
  return date.toISOString().slice(0, 10)
}
