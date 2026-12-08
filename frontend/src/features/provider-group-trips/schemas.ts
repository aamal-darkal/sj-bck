import { z } from 'zod'
import type { TripBookingInput, TripInput } from './api/officeGroupTripsApi'
import type { GroupTrip } from '../group-trips/types'

const date = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'اختر تاريخاً.')

export const tripSchema = z
  .object({
    title: z.string().trim().min(1, 'عنوان الرحلة مطلوب.').max(150, 'يجب ألا يتجاوز العنوان 150 حرفاً.'),
    program: z.string().trim().min(1, 'برنامج الرحلة مطلوب.').max(5000, 'يجب ألا يتجاوز البرنامج 5000 حرف.'),
    start_date: date,
    end_date: date,
    price: z.string().trim().regex(/^\d+(\.\d{1,2})?$/, 'أدخل سعراً موجباً بمنزلتين عشريتين على الأكثر.'),
    capacity: z
      .string()
      .trim()
      .regex(/^\d+$/, 'أدخل عدد المقاعد.')
      .refine((value) => Number(value) >= 1 && Number(value) <= 1000, 'عدد المقاعد من 1 إلى 1000.'),
  })
  .refine((values) => values.end_date >= values.start_date, { path: ['end_date'], message: 'يجب ألا يسبق تاريخ النهاية تاريخ البداية.' })

export type TripValues = z.infer<typeof tripSchema>

export const emptyTrip: TripValues = { title: '', program: '', start_date: '', end_date: '', price: '', capacity: '' }

export function tripToValues(trip: GroupTrip): TripValues {
  return {
    title: trip.title,
    program: trip.program,
    start_date: trip.start_date,
    end_date: trip.end_date,
    price: trip.price,
    capacity: String(trip.capacity),
  }
}

export function valuesToTripInput(values: TripValues): TripInput {
  return { ...values, price: Number(values.price), capacity: Number(values.capacity) }
}

export const tripBookingSchema = z
  .object({
    service_id: z.string().min(1, 'اختر الخدمة.'),
    start_date: date,
    end_date: date,
    persons: z
      .string()
      .regex(/^\d+$/, 'أدخل عدد الأشخاص.')
      .refine((value) => Number(value) >= 1 && Number(value) <= 500, 'عدد الأشخاص من 1 إلى 500.'),
  })
  .refine((values) => values.end_date >= values.start_date, { path: ['end_date'], message: 'يجب ألا يسبق تاريخ النهاية تاريخ البداية.' })

export type TripBookingValues = z.infer<typeof tripBookingSchema>

export function tripBookingDefaults(trip: GroupTrip): TripBookingValues {
  return { service_id: '', start_date: trip.start_date, end_date: trip.end_date, persons: String(Math.max(1, trip.registered_persons)) }
}

export function valuesToTripBookingInput(values: TripBookingValues): TripBookingInput {
  return { service_id: Number(values.service_id), start_date: values.start_date, end_date: values.end_date, persons: Number(values.persons) }
}
