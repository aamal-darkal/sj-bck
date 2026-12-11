import { z } from 'zod'
import type { ComplaintInput, ComplaintTarget } from './types'

export const complaintSchema = z.object({
  reason_id: z.string().min(1, 'اختر سبب الشكوى.'),
  text: z.string().trim().min(1, 'اكتب نص الشكوى.').max(255, 'نص الشكوى 255 حرفاً على الأكثر.'),
})

export type ComplaintValues = z.infer<typeof complaintSchema>

export function valuesToComplaintInput(target: ComplaintTarget, values: ComplaintValues): ComplaintInput {
  return { ...target, reason_id: Number(values.reason_id), text: values.text.trim() }
}
