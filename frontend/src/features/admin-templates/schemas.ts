import { z } from 'zod'
import { dataTypes } from '../templates/types'

export const templateSchema = z.object({
  category_id: z.string().min(1, 'يرجى اختيار التصنيف الرئيسي.'),
  sub_category_id: z.string(),
  name: z.string().trim().min(1, 'حقل اسم القالب مطلوب.').max(255),
  description: z.string().max(2000, 'يجب ألا يتجاوز الوصف 2000 حرف.'),
  requires_location: z.boolean(),
})

/** Options are typed one per line; they are required, without duplicates, for select fields only. */
export function optionLines(value: string): string[] {
  return value
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
}

export const fieldSchema = z
  .object({
    field_key: z
      .string()
      .trim()
      .regex(/^[a-z][a-z0-9_]*$/, 'يبدأ المفتاح بحرف لاتيني صغير ويتكون من أحرف لاتينية صغيرة وأرقام وشرطة سفلية.')
      .max(64),
    label: z.string().trim().min(1, 'حقل عنوان الحقل مطلوب.').max(255),
    description: z.string().max(1000),
    data_type: z.enum(dataTypes, 'يرجى اختيار نوع البيانات.'),
    is_required: z.boolean(),
    options: z.string(),
  })
  .superRefine((values, context) => {
    if (values.data_type !== 'select') {
      return
    }

    const options = optionLines(values.options)

    if (options.length === 0) {
      context.addIssue({ code: 'custom', path: ['options'], message: 'أضف خياراً واحداً على الأقل.' })
    } else if (new Set(options).size !== options.length) {
      context.addIssue({ code: 'custom', path: ['options'], message: 'لا يجوز تكرار الخيارات.' })
    }
  })

export type TemplateValues = z.infer<typeof templateSchema>
export type FieldValues = z.infer<typeof fieldSchema>
