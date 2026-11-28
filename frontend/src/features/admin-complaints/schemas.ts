import { z } from 'zod'
import type { CloseComplaintInput } from './types'

export const closeComplaintSchema = z
  .object({
    status: z.string().regex(/^(resolved|rejected)$/, 'اختر نتيجة المراجعة.'),
    admin_note: z.string().max(1000, 'الملاحظة 1000 حرف على الأكثر.'),
  })
  .refine((values) => values.status !== 'rejected' || values.admin_note.trim() !== '', {
    path: ['admin_note'],
    message: 'اكتب ملاحظة للسائح عند رفض الشكوى.',
  })

export type CloseComplaintValues = z.infer<typeof closeComplaintSchema>

export function valuesToCloseInput(values: CloseComplaintValues): CloseComplaintInput {
  const note = values.admin_note.trim()

  return { status: values.status as CloseComplaintInput['status'], admin_note: note === '' ? null : note }
}
