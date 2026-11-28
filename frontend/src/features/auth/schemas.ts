import { z } from 'zod'

const email = z.email('يجب أن يكون البريد الإلكتروني صحيحاً.')

/** Same rule as the backend: at least 8 characters with letters and numbers. */
export const password = z
  .string()
  .min(8, 'يجب أن تتكون كلمة المرور من 8 أحرف على الأقل.')
  .regex(/\p{L}/u, 'يجب أن تحتوي كلمة المرور على حرف واحد على الأقل.')
  .regex(/\d/, 'يجب أن تحتوي كلمة المرور على رقم واحد على الأقل.')

export const loginSchema = z.object({
  email,
  password: z.string().min(1, 'حقل كلمة المرور مطلوب.'),
})

export const accountSchema = z.object({
  name: z.string().trim().min(1, 'حقل الاسم مطلوب.').max(255),
  email,
  password,
  password_confirmation: z.string(),
})

export const passwordsMatch = {
  check: (values: { password: string; password_confirmation: string }) => values.password === values.password_confirmation,
  params: { message: 'تأكيد كلمة المرور غير مطابق.', path: ['password_confirmation'] },
}

export const registerTouristSchema = accountSchema.refine(passwordsMatch.check, passwordsMatch.params)

export const forgotPasswordSchema = z.object({ email })

export const changeEmailSchema = z.object({ email })

export const resetPasswordSchema = z
  .object({ password, password_confirmation: z.string() })
  .refine(passwordsMatch.check, passwordsMatch.params)

export type LoginValues = z.infer<typeof loginSchema>
export type RegisterTouristValues = z.infer<typeof registerTouristSchema>
export type ForgotPasswordValues = z.infer<typeof forgotPasswordSchema>
export type ChangeEmailValues = z.infer<typeof changeEmailSchema>
export type ResetPasswordValues = z.infer<typeof resetPasswordSchema>
