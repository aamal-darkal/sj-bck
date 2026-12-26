import { z } from 'zod'
import { isInsideSyria, outsideSyriaMessage } from '../../shared/geo/syria'
import type { DetailsInput } from './api/profileApi'
import { weeklyDaysSchema } from '../../shared/hours/weeklyHours'
import { contactTypes, type ContactType, type FullProfile, type ProfileContact } from './types'

export const detailsSchema = z
  .object({
    business_name: z.string().trim().min(1, 'حقل اسم المنشأة مطلوب.').max(255),
    description: z.string().trim().min(1, 'حقل الوصف مطلوب.').max(2000, 'يجب ألا يتجاوز الوصف 2000 حرف.'),
    governorate_id: z.string(),
    apply_governorate_to_services: z.boolean(),
    latitude: z.string(),
    longitude: z.string(),
    sub_category_ids: z.array(z.string()),
    interest_ids: z.array(z.string()),
  })
  .refine((values) => (values.latitude === '') === (values.longitude === ''), {
    message: 'حدد الموقع على الخريطة أو أزله.',
    path: ['latitude'],
  })
  .refine((values) => values.latitude === '' || isInsideSyria({ latitude: Number(values.latitude), longitude: Number(values.longitude) }), {
    message: outsideSyriaMessage,
    path: ['latitude'],
  })

export type DetailsValues = z.infer<typeof detailsSchema>

export function profileToDetails(profile: FullProfile): DetailsValues {
  return {
    business_name: profile.business_name,
    description: profile.description,
    governorate_id: profile.governorate_id?.toString() ?? '',
    apply_governorate_to_services: false,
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
    governorate_id: values.governorate_id === '' ? null : Number(values.governorate_id),
    apply_governorate_to_services: values.apply_governorate_to_services,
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

/** Weekly hours live under "days"; the rules and conversions are shared with public places. */
export const hoursSchema = z.object({ days: weeklyDaysSchema })

export type HoursValues = z.infer<typeof hoursSchema>
