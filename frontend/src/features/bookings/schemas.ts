import { z } from 'zod'
import { answerDefaults, answersToInput, buildAnswersSchema, type BookingAnswerValues, type BookingField } from '../../shared/forms/bookingFields'
import type { BookingInput } from './api/bookingsApi'
import type { BookingDraft } from './types'

const date = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'اختر تاريخاً.')

export type BookingValues = {
  start_date: string
  end_date: string
  persons: string
  answers: BookingAnswerValues
}

/** The booking form's rules: dates and people, plus the fields the provider asks for. */
export function buildBookingSchema(fields: BookingField[] = []) {
  return z
    .object({
      start_date: date,
      end_date: date,
      persons: z.string().regex(/^\d+$/, 'أدخل عدد الأشخاص.').refine((value) => Number(value) >= 1 && Number(value) <= 50, 'عدد الأشخاص من 1 إلى 50.'),
      answers: buildAnswersSchema(fields),
    })
    .refine((values) => values.end_date >= values.start_date, { path: ['end_date'], message: 'يجب ألا يسبق تاريخ النهاية تاريخ البداية.' })
}

export function draftToValues(draft: BookingDraft): BookingValues {
  return { start_date: draft.startDate, end_date: draft.endDate, persons: String(draft.persons), answers: answerDefaults(draft.fields ?? []) }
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
    ...(draft.fields?.length ? { answers: answersToInput(draft.fields, values.answers) } : {}),
  }
}

/** A calendar date ("2027-01-02") moved by whole days, without time zone shifts. */
export function addDays(value: string, days: number): string {
  const date = new Date(`${value}T00:00:00Z`)
  date.setUTCDate(date.getUTCDate() + days)
  return date.toISOString().slice(0, 10)
}
