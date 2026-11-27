import { z } from 'zod'
import type { IntegrationInput } from './api/integrationApi'
import { cancelMethods, createMethods, requestFields, responseFieldTypes, statusMethods, type BookingConfig, type Integration } from './types'

const referencePath = z
  .string()
  .trim()
  .refine((value) => value.startsWith('/'), 'يبدأ المسار بـ /.')
  .refine((value) => value.includes('{reference}'), 'يجب أن يحتوي المسار على {reference} مكان رقم الحجز.')

/** The token is required only when the integration is first saved; left empty later, the saved one is kept. */
export function buildIntegrationSchema(isNew: boolean) {
  return z.object({
    base_url: z
      .string()
      .trim()
      .regex(/^https?:\/\/\S+$/i, 'أدخل عنواناً يبدأ بـ http:// أو https://.'),
    status_path: referencePath,
    status_method: z.enum(statusMethods),
    cancel_path: z.union([z.literal(''), referencePath]),
    cancel_method: z.enum(cancelMethods),
    auth_token: isNew ? z.string().trim().min(1, 'أدخل رمز المصادقة.') : z.string(),
  })
}

export type IntegrationValues = z.infer<ReturnType<typeof buildIntegrationSchema>>

export function integrationToValues(integration: Integration | null): IntegrationValues {
  return {
    base_url: integration?.base_url ?? '',
    status_path: integration?.status_path ?? '/bookings/{reference}',
    status_method: integration?.status_method ?? 'GET',
    cancel_path: integration?.cancel_path ?? '',
    cancel_method: integration?.cancel_method ?? 'POST',
    auth_token: '',
  }
}

/** The saved settings sent back with remove_token, so only the token changes. */
export function removeTokenInput(integration: Integration): IntegrationInput {
  return {
    base_url: integration.base_url,
    status_path: integration.status_path,
    status_method: integration.status_method,
    cancel_path: integration.cancel_path,
    cancel_method: integration.cancel_method,
    auth_token: null,
    remove_token: true,
  }
}

export function valuesToIntegrationInput(values: IntegrationValues): IntegrationInput {
  return {
    base_url: values.base_url.trim(),
    status_path: values.status_path.trim(),
    status_method: values.status_method,
    cancel_path: values.cancel_path.trim() || null,
    cancel_method: values.cancel_method,
    auth_token: values.auth_token.trim() || null,
  }
}

export const bookingConfigSchema = z.object({
  create_path: z
    .string()
    .trim()
    .refine((value) => value.startsWith('/'), 'يبدأ المسار بـ /.'),
  http_method: z.enum(createMethods),
  request_fields: z.array(z.enum(requestFields)).min(1, 'اختر حقلاً واحداً على الأقل.'),
  response_fields: z.array(
    z.object({
      name: z
        .string()
        .trim()
        .regex(/^[a-z][a-z0-9_]{0,49}$/, 'اسم الحقل بأحرف إنجليزية صغيرة وأرقام وشرطة سفلية، ويبدأ بحرف.')
        .refine((value) => value !== 'reference' && value !== 'status', 'الحقلان reference و status مطلوبان دائماً ولا حاجة لإضافتهما.'),
      type: z.enum(responseFieldTypes),
    }),
  ),
})

export type BookingConfigValues = z.infer<typeof bookingConfigSchema>

export function bookingConfigToValues(config: BookingConfig | null): BookingConfigValues {
  return {
    create_path: config?.create_path ?? '',
    http_method: config?.http_method ?? 'POST',
    request_fields: config?.request_fields ?? ['customer_name', 'customer_email', 'start_date', 'end_date', 'persons'],
    response_fields: config?.response_fields ?? [],
  }
}
