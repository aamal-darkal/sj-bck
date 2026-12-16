import { z } from 'zod'

const name = z.string().trim().min(1, 'حقل الاسم مطلوب.').max(255, 'يجب ألا يتجاوز الاسم 255 حرفاً.')

/** Trip types are checkboxes; an anchor (chosen first when planning) exists only for medical and educational trips. */
export const categorySchema = z
  .object({
    name,
    offers_group_trips: z.boolean(),
    tourism: z.boolean(),
    medical: z.boolean(),
    educational: z.boolean(),
    medical_anchor: z.boolean(),
    educational_anchor: z.boolean(),
  })
  .refine((values) => values.tourism || values.medical || values.educational, {
    message: 'اختر نوع رحلة واحداً على الأقل.',
    path: ['tourism'],
  })

export const subCategorySchema = z.object({ name })

export const interestSchema = z.object({
  short_name: z.string().trim().min(1, 'حقل الاسم المختصر مطلوب.').max(255),
  question_text: z.string().trim().min(1, 'حقل نص السؤال مطلوب.').max(255, 'يجب ألا يتجاوز السؤال 255 حرفاً.'),
  is_active: z.boolean(),
})

export const transportModeSchema = z.object({
  name,
  price_per_km: z
    .string()
    .trim()
    .regex(/^\d+(\.\d{1,2})?$/, 'أدخل سعراً موجباً بمنزلتين عشريتين على الأكثر.'),
  capacity: z
    .string()
    .trim()
    .regex(/^\d+$/, 'أدخل عدداً صحيحاً من 1 إلى 100.')
    .refine((value) => Number(value) >= 1 && Number(value) <= 100, 'أدخل عدداً صحيحاً من 1 إلى 100.'),
})

export const complaintReasonSchema = z.object({
  label: z.string().trim().min(1, 'حقل السبب مطلوب.').max(255),
})

export type CategoryValues = z.infer<typeof categorySchema>
export type SubCategoryValues = z.infer<typeof subCategorySchema>
export type InterestValues = z.infer<typeof interestSchema>
export type TransportModeValues = z.infer<typeof transportModeSchema>
export type ComplaintReasonValues = z.infer<typeof complaintReasonSchema>
