import { z } from 'zod'
import type { DetailsInput } from './api/profileApi'
import { contactTypes, type ContactType, type FullProfile, type ProfileContact, type WorkingHour } from './types'

const coordinate = z.string().trim().refine((value) => value === '' || /^-?\d{1,3}(\.\d+)?$/.test(value), 'أدخل إحداثية صحيحة.')

export const detailsSchema = z
  .object({
    business_name: z.string().trim().min(1, 'حقل اسم المنشأة مطلوب.').max(255),
    description: z.string().trim().min(1, 'حقل الوصف مطلوب.').max(2000, 'يجب ألا يتجاوز الوصف 2000 حرف.'),
    latitude: coordinate,
    longitude: coordinate,
    sub_category_ids: z.array(z.string()),
    interest_ids: z.array(z.string()),
  })
  .refine((values) => (values.latitude === '') === (values.longitude === ''), {
    message: 'أدخل خط العرض وخط الطول معاً أو اتركهما فارغين.',
    path: ['longitude'],
  })

export type DetailsValues = z.infer<typeof detailsSchema>

export function profileToDetails(profile: FullProfile): DetailsValues {
  return {
    business_name: profile.business_name,
    description: profile.description,
    latitude: profile.latitude ?? '',
    longitude: profile.longitude ?? '',
    sub_category_ids: profile.sub_category_ids.map(String),
    interest_ids: profile.interest_ids.map(String),
  }
}

export function detailsToInput(values: DetailsValues): DetailsInput {
  return {
    business_name: values.business_name.trim(),
    description: values.description.trim(),
    latitude: values.latitude === '' ? null : Number(values.latitude),
    longitude: values.longitude === '' ? null : Number(values.longitude),
    sub_category_ids: values.sub_category_ids.map(Number),
    interest_ids: values.interest_ids.map(Number),
  }
}

/** Same formats as the backend checks. */
const contactFormats: Record<ContactType, [RegExp, string]> = {
  phone: [/^\+?[0-9][0-9 -]{6,19}$/, 'أدخل رقم هاتف صحيحاً، مثل +963 11 123 4567.'],
  whatsapp: [/^\+?[0-9][0-9 -]{6,19}$/, 'أدخل رقم واتساب صحيحاً، مثل +963 944 123 456.'],
  telegram: [/^(@[A-Za-z0-9_]{5,32}|https:\/\/t\.me\/[A-Za-z0-9_]{5,32})$/, 'أدخل اسم مستخدم تلغرام يبدأ بـ @ أو رابط t.me.'],
  website: [/^https?:\/\/\S+\.\S+$/, 'أدخل رابط موقع يبدأ بـ http:// أو https://.'],
}

export const contactsSchema = z
  .object({
    contacts: z
      .array(
        z.object({
          type: z.enum(contactTypes),
          value: z.string().trim().min(1, 'حقل القيمة مطلوب.').max(255),
          is_primary: z.boolean(),
          is_public: z.boolean(),
        }),
      )
      .max(10, 'يمكن إضافة 10 وسائل تواصل على الأكثر.'),
  })
  .superRefine(({ contacts }, context) => {
    const primaryTypes = new Set<ContactType>()

    contacts.forEach((contact, index) => {
      const [pattern, message] = contactFormats[contact.type]

      if (contact.value.trim() !== '' && !pattern.test(contact.value.trim())) {
        context.addIssue({ code: 'custom', path: ['contacts', index, 'value'], message })
      }

      if (contact.is_primary) {
        if (primaryTypes.has(contact.type)) {
          context.addIssue({ code: 'custom', path: ['contacts', index, 'is_primary'], message: 'يمكن تحديد وسيلة أساسية واحدة فقط لكل نوع.' })
        }

        primaryTypes.add(contact.type)
      }
    })
  })

export type ContactsValues = z.infer<typeof contactsSchema>

export const emptyContact: ProfileContact = { type: 'phone', value: '', is_primary: false, is_public: true }

const time = z.string().regex(/^\d{2}:\d{2}$/, 'أدخل وقتاً صحيحاً.')

/** One entry per weekday (0 = Saturday … 6 = Friday); an open day has one or two shifts. */
export const hoursSchema = z
  .object({
    days: z.array(
      z.object({
        open: z.boolean(),
        shifts: z.array(z.object({ opens_at: time, closes_at: time })).max(2),
      }),
    ),
  })
  .superRefine(({ days }, context) => {
    days.forEach((day, dayIndex) => {
      if (!day.open) {
        return
      }

      day.shifts.forEach((shift, shiftIndex) => {
        if (shift.closes_at <= shift.opens_at) {
          context.addIssue({
            code: 'custom',
            path: ['days', dayIndex, 'shifts', shiftIndex, 'closes_at'],
            message: 'يجب أن يكون وقت الإغلاق بعد وقت الفتح.',
          })
        }
      })

      const [first, second] = day.shifts

      if (first && second && first.opens_at < second.closes_at && second.opens_at < first.closes_at) {
        context.addIssue({
          code: 'custom',
          path: ['days', dayIndex, 'shifts', 1, 'opens_at'],
          message: 'تتداخل الفترتان في اليوم نفسه.',
        })
      }
    })
  })

export type HoursValues = z.infer<typeof hoursSchema>

export function hoursToValues(hours: WorkingHour[]): HoursValues {
  return {
    days: Array.from({ length: 7 }, (_, day) => {
      const shifts = hours
        .filter((hour) => hour.day_of_week === day)
        .map(({ opens_at, closes_at }) => ({ opens_at, closes_at }))

      return { open: shifts.length > 0, shifts: shifts.length > 0 ? shifts : [{ opens_at: '09:00', closes_at: '17:00' }] }
    }),
  }
}

/** The request's hour list, and for each of its rows the form path it came from (to place server errors). */
export function valuesToHours(values: HoursValues): { hours: WorkingHour[]; paths: string[] } {
  const hours: WorkingHour[] = []
  const paths: string[] = []

  values.days.forEach((day, dayIndex) => {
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
