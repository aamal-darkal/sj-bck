import { z } from 'zod'
import { accountSchema, passwordsMatch } from '../auth/schemas'

export const registerProviderSchema = accountSchema
  .extend({
    business_name: z.string().trim().min(1, 'حقل اسم المنشأة مطلوب.').max(255),
    description: z.string().trim().min(1, 'حقل الوصف مطلوب.').max(2000, 'يجب ألا يتجاوز الوصف 2000 حرف.'),
    main_category_id: z.string().min(1, 'يرجى اختيار التصنيف الرئيسي.'),
    sub_category_ids: z.array(z.string()),
  })
  .refine(passwordsMatch.check, passwordsMatch.params)

export type RegisterProviderValues = z.infer<typeof registerProviderSchema>
