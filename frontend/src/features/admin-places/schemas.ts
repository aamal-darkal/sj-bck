import { z } from 'zod'
import { activityLevels, type ActivityLevel } from '../../shared/activity/activity'
import { isInsideSyria, outsideSyriaMessage } from '../../shared/geo/syria'
import { daysToHours, hoursToDays, weeklyDaysSchema } from '../../shared/hours/weeklyHours'
import type { Place, PlaceImage } from '../places/types'
import type { ImageCredits, PlaceInput } from './api/adminPlacesApi'

const optionalNumber = (message: string) => z.string().trim().refine((value) => value === '' || /^\d+(\.\d{1,2})?$/.test(value), message)

export const placeSchema = z
  .object({
    governorate_id: z.string().min(1, 'يرجى اختيار المحافظة.'),
    name: z.string().trim().min(1, 'حقل اسم المكان مطلوب.').max(255),
    description: z.string().max(5000, 'يجب ألا يتجاوز الوصف 5000 حرف.'),
    latitude: z.string(),
    longitude: z.string(),
    estimated_duration_minutes: z.string().trim().refine((value) => value === '' || /^\d+$/.test(value), 'أدخل عدد دقائق صحيحاً.'),
    activity_level: z.string().refine((value) => activityLevels.some((level) => level === value), 'يرجى اختيار مستوى النشاط.'),
    entry_price: optionalNumber('أدخل سعراً صحيحاً بمنزلتين عشريتين على الأكثر.'),
    is_outdoor: z.boolean(),
    is_active: z.boolean(),
    is_always_open: z.boolean(),
    interest_ids: z.array(z.string()),
    days: weeklyDaysSchema,
  })
  .refine((values) => values.latitude !== '' && values.longitude !== '', { message: 'حدد موقع المكان على الخريطة.', path: ['latitude'] })
  .refine((values) => values.latitude === '' || values.longitude === '' || isInsideSyria({ latitude: Number(values.latitude), longitude: Number(values.longitude) }), {
    message: outsideSyriaMessage,
    path: ['latitude'],
  })
  .refine((values) => values.is_always_open || values.days.some((day) => day.open), {
    message: 'حدد ساعات العمل أو اختر أن المكان مفتوح دائماً.',
    path: ['is_always_open'],
  })

export type PlaceValues = z.infer<typeof placeSchema>

export function placeToValues(place: Place | null): PlaceValues {
  return {
    governorate_id: place ? String(place.governorate_id) : '',
    name: place?.name ?? '',
    description: place?.description ?? '',
    latitude: place?.latitude ?? '',
    longitude: place?.longitude ?? '',
    estimated_duration_minutes: place?.estimated_duration_minutes?.toString() ?? '',
    activity_level: place?.activity_level ?? '',
    entry_price: place?.entry_price ?? '',
    is_outdoor: place?.is_outdoor ?? false,
    is_active: place?.is_active ?? true,
    is_always_open: place?.is_always_open ?? false,
    interest_ids: (place?.interests ?? []).map((interest) => String(interest.id)),
    days: hoursToDays(place?.working_hours ?? []),
  }
}

export function valuesToPlaceInput(values: PlaceValues): { input: PlaceInput; hourPaths: string[] } {
  const { hours, paths } = daysToHours(values.days)
  const optional = (value: string) => (value.trim() === '' ? null : Number(value))

  return {
    hourPaths: paths,
    input: {
      governorate_id: Number(values.governorate_id),
      name: values.name.trim(),
      description: values.description.trim() || null,
      latitude: Number(values.latitude),
      longitude: Number(values.longitude),
      is_always_open: values.is_always_open,
      hours: values.is_always_open ? [] : hours,
      estimated_duration_minutes: optional(values.estimated_duration_minutes),
      activity_level: values.activity_level as ActivityLevel,
      entry_price: optional(values.entry_price),
      is_outdoor: values.is_outdoor,
      is_active: values.is_active,
      interest_ids: values.interest_ids.map(Number),
    },
  }
}

const optionalUrl = z
  .string()
  .trim()
  .refine((value) => value === '' || /^https?:\/\/\S+$/.test(value), 'أدخل رابطاً يبدأ بـ http:// أو https://.')

/** Author and license are required for every photo; the links are optional (the team's own photos have no source). */
export const creditsSchema = z.object({
  author: z.string().trim().min(1, 'حقل صاحب الصورة مطلوب.').max(255),
  license: z.string().trim().min(1, 'حقل الترخيص مطلوب.').max(100),
  license_url: optionalUrl,
  source_url: optionalUrl,
})

export type CreditsValues = z.infer<typeof creditsSchema>

export const emptyCredits: CreditsValues = { author: '', license: '', license_url: '', source_url: '' }

export function imageToCredits(image: PlaceImage): CreditsValues {
  return { author: image.author, license: image.license, license_url: image.license_url ?? '', source_url: image.source_url ?? '' }
}

export function creditsToInput(values: CreditsValues): ImageCredits {
  return {
    author: values.author.trim(),
    license: values.license.trim(),
    license_url: values.license_url.trim() || null,
    source_url: values.source_url.trim() || null,
  }
}
