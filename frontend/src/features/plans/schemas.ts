import { z } from 'zod'
import { isInsideSyria, outsideSyriaMessage, type GeoPoint } from '../../shared/geo/syria'
import type { CommitmentInput, PlanInput, PlanItemInput } from './api/plansApi'
import type { Plan, PlanCommitment, PlanItem } from './types'

export const planSchema = z
  .object({
    title: z.string().trim().min(1, 'حقل عنوان الخطة مطلوب.').max(255),
    trip_type: z.enum(['tourism', 'medical', 'educational']),
    start_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'يرجى اختيار تاريخ البداية.'),
    duration_days: z.string().regex(/^\d+$/, 'أدخل عدد الأيام.').refine((value) => Number(value) >= 1 && Number(value) <= 30, 'مدة الرحلة من 1 إلى 30 يوماً.'),
    travellers: z.string().regex(/^\d+$/, 'أدخل عدد المسافرين.').refine((value) => Number(value) >= 1 && Number(value) <= 50, 'عدد المسافرين من 1 إلى 50.'),
    budget: z.string().trim().refine((value) => value === '' || /^\d+(\.\d{1,2})?$/.test(value), 'أدخل ميزانية صحيحة.'),
    transport_mode_id: z.string(),
    start_latitude: z.string(),
    start_longitude: z.string(),
  })
  .refine((values) => (values.start_latitude === '') === (values.start_longitude === ''), {
    message: 'حدد نقطة البداية على الخريطة أو أزلها.',
    path: ['start_latitude'],
  })
  .refine((values) => values.start_latitude === '' || isInsideSyria({ latitude: Number(values.start_latitude), longitude: Number(values.start_longitude) }), {
    message: outsideSyriaMessage,
    path: ['start_latitude'],
  })

export type PlanValues = z.infer<typeof planSchema>

export function planToValues(plan: Plan | null): PlanValues {
  return {
    title: plan?.title ?? '',
    trip_type: plan?.trip_type ?? 'tourism',
    start_date: plan?.start_date ?? '',
    duration_days: String(plan?.duration_days ?? 3),
    travellers: String(plan?.travellers ?? 1),
    budget: plan?.budget ?? '',
    transport_mode_id: plan?.transport_mode_id ? String(plan.transport_mode_id) : '',
    start_latitude: plan?.start_latitude ?? '',
    start_longitude: plan?.start_longitude ?? '',
  }
}

/** The start point kept in the form as text, or null when none is set. */
export function startPointOf(values: Pick<PlanValues, 'start_latitude' | 'start_longitude'>): GeoPoint | null {
  return values.start_latitude === '' || values.start_longitude === '' ? null : { latitude: Number(values.start_latitude), longitude: Number(values.start_longitude) }
}

export function startPointValues(point: GeoPoint | null): Pick<PlanValues, 'start_latitude' | 'start_longitude'> {
  return { start_latitude: point ? String(point.latitude) : '', start_longitude: point ? String(point.longitude) : '' }
}

export function valuesToPlanInput(values: PlanValues): PlanInput {
  const optional = (value: string) => (value.trim() === '' ? null : Number(value))

  return {
    title: values.title.trim(),
    trip_type: values.trip_type,
    start_date: values.start_date,
    duration_days: Number(values.duration_days),
    travellers: Number(values.travellers),
    budget: optional(values.budget),
    transport_mode_id: optional(values.transport_mode_id),
    start_latitude: optional(values.start_latitude),
    start_longitude: optional(values.start_longitude),
  }
}

const time = z.string().regex(/^\d{2}:\d{2}$/, 'أدخل وقتاً صحيحاً.')

/** Built for a plan so the days stay within its duration. */
export function buildItemSchema(durationDays: number) {
  return z
    .object({
      item_type: z.enum(['place', 'service', 'stay', 'free_time']),
      day_no: z.string().min(1, 'اختر اليوم.'),
      end_day_no: z.string(),
      place_id: z.string(),
      service_id: z.string(),
      start_time: time,
      end_time: time,
    })
    .superRefine((values, context) => {
      if (values.item_type === 'place' && !values.place_id) {
        context.addIssue({ code: 'custom', path: ['place_id'], message: 'اختر مكاناً.' })
      }

      if ((values.item_type === 'service' || values.item_type === 'stay') && !values.service_id) {
        context.addIssue({ code: 'custom', path: ['service_id'], message: 'اختر خدمة.' })
      }

      if (values.item_type === 'stay') {
        if (!values.end_day_no || Number(values.end_day_no) <= Number(values.day_no) || Number(values.end_day_no) > durationDays) {
          context.addIssue({ code: 'custom', path: ['end_day_no'], message: 'يجب أن يكون يوم المغادرة بعد يوم الوصول وضمن الرحلة.' })
        }
      } else if (values.end_time <= values.start_time) {
        context.addIssue({ code: 'custom', path: ['end_time'], message: 'يجب أن يكون وقت النهاية بعد وقت البداية.' })
      }
    })
}

export type ItemValues = z.infer<ReturnType<typeof buildItemSchema>>

export function itemToValues(item: PlanItem | null): ItemValues {
  return {
    item_type: item && item.item_type !== 'commitment' ? item.item_type : 'place',
    day_no: String(item?.day_no ?? 1),
    end_day_no: item?.end_day_no ? String(item.end_day_no) : '',
    place_id: item?.place ? String(item.place.id) : '',
    service_id: item?.service ? String(item.service.id) : '',
    start_time: item?.start_time ?? '10:00',
    end_time: item?.end_time ?? '11:00',
  }
}

export function valuesToItemInput(values: ItemValues): PlanItemInput {
  return {
    item_type: values.item_type,
    day_no: Number(values.day_no),
    start_time: values.start_time,
    end_time: values.end_time,
    ...(values.item_type === 'stay' ? { end_day_no: Number(values.end_day_no) } : {}),
    ...(values.item_type === 'place' ? { place_id: Number(values.place_id) } : {}),
    ...(values.item_type === 'service' || values.item_type === 'stay' ? { service_id: Number(values.service_id) } : {}),
  }
}

export function buildCommitmentSchema(durationDays: number) {
  return z
    .object({
      title: z.string().trim().min(1, 'حقل عنوان الموعد مطلوب.').max(255),
      kind: z.enum(['medical_appointment', 'study_period', 'other']),
      day_no: z.string().refine((value) => Number(value) >= 1 && Number(value) <= durationDays, 'اختر يوماً ضمن الرحلة.'),
      start_time: time,
      end_time: time,
    })
    .refine((values) => values.end_time > values.start_time, { path: ['end_time'], message: 'يجب أن يكون وقت النهاية بعد وقت البداية.' })
}

export type CommitmentValues = z.infer<ReturnType<typeof buildCommitmentSchema>>

export function commitmentToValues(commitment: PlanCommitment | null, plan: Plan): CommitmentValues {
  return {
    title: commitment?.title ?? '',
    kind: commitment?.kind ?? (plan.trip_type === 'educational' ? 'study_period' : plan.trip_type === 'medical' ? 'medical_appointment' : 'other'),
    day_no: String(commitment?.day_no ?? 1),
    start_time: commitment?.start_time ?? '09:00',
    end_time: commitment?.end_time ?? '10:00',
  }
}

export function valuesToCommitmentInput(values: CommitmentValues): CommitmentInput {
  return { ...values, title: values.title.trim(), day_no: Number(values.day_no) }
}
