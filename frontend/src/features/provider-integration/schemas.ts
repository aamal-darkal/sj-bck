import { z } from 'zod'
import type { IntegrationInput } from './api/integrationApi'
import {
  bookingFieldTypes,
  cancelMethods,
  createMethods,
  MAX_BOOKING_FIELD_OPTIONS,
  MAX_BOOKING_FIELDS,
  requestFields,
  reservedBookingFieldKeys,
  responseFieldTypes,
  statusMethods,
  type BookingConfig,
  type Integration,
} from './types'

const referencePath = z
  .string()
  .trim()
  .refine((value) => value.startsWith('/'), 'يبدأ المسار بـ /.')
  .refine((value) => value.includes('{reference}'), 'يجب أن يحتوي المسار على {reference} مكان رقم الحجز.')

/** The token is optional; left empty, a saved token is kept. */
export const integrationSchema = z.object({
  base_url: z
    .string()
    .trim()
    .regex(/^https?:\/\/\S+$/i, 'أدخل عنواناً يبدأ بـ http:// أو https://.'),
  status_path: referencePath,
  status_method: z.enum(statusMethods),
  cancel_path: z.union([z.literal(''), referencePath]),
  cancel_method: z.enum(cancelMethods),
  auth_token: z.string(),
})

export type IntegrationValues = z.infer<typeof integrationSchema>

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
  booking_fields: z
    .array(
      z.object({
        key: z
          .string()
          .trim()
          .regex(/^[a-z][a-z0-9_]{0,49}$/, 'مفتاح الحقل بأحرف إنجليزية صغيرة وأرقام وشرطة سفلية، ويبدأ بحرف.')
          .refine((value) => !reservedBookingFieldKeys.includes(value), 'هذا المفتاح تستخدمه المنصة، اختر مفتاحاً آخر.'),
        label: z.string().trim().min(1, 'أدخل عنوان الحقل.').max(255, 'أقصى طول 255 حرفاً.'),
        type: z.enum(bookingFieldTypes),
        required: z.boolean(),
        /** One option per line; used only by a list field. */
        options_text: z.string(),
      }),
    )
    .max(MAX_BOOKING_FIELDS, `أقصى عدد للحقول الإضافية ${MAX_BOOKING_FIELDS}.`)
    .superRefine((fields, context) => {
      const seen = new Set<string>()

      fields.forEach((field, index) => {
        if (seen.has(field.key.trim())) {
          context.addIssue({ code: 'custom', path: [index, 'key'], message: 'هذا المفتاح مكرر.' })
        }

        seen.add(field.key.trim())

        if (field.type === 'select') {
          const options = splitOptions(field.options_text)

          if (options.length === 0) {
            context.addIssue({ code: 'custom', path: [index, 'options_text'], message: 'أدخل خياراً واحداً على الأقل.' })
          } else if (options.length > MAX_BOOKING_FIELD_OPTIONS) {
            context.addIssue({ code: 'custom', path: [index, 'options_text'], message: `أقصى عدد للخيارات ${MAX_BOOKING_FIELD_OPTIONS}.` })
          } else if (new Set(options).size !== options.length) {
            context.addIssue({ code: 'custom', path: [index, 'options_text'], message: 'الخيارات يجب ألا تتكرر.' })
          }
        }
      })
    }),
})

export type BookingConfigValues = z.infer<typeof bookingConfigSchema>

function splitOptions(text: string): string[] {
  return text
    .split('\n')
    .map((option) => option.trim())
    .filter((option) => option !== '')
}

export function bookingConfigToValues(config: BookingConfig | null): BookingConfigValues {
  return {
    create_path: config?.create_path ?? '',
    http_method: config?.http_method ?? 'POST',
    request_fields: config?.request_fields ?? ['customer_name', 'customer_email', 'start_date', 'end_date', 'persons'],
    response_fields: config?.response_fields ?? [],
    booking_fields: (config?.booking_fields ?? []).map((field) => ({
      key: field.key,
      label: field.label,
      type: field.type,
      required: field.required,
      options_text: (field.options ?? []).join('\n'),
    })),
  }
}

export function valuesToBookingConfigInput(values: BookingConfigValues): BookingConfig {
  return {
    ...values,
    booking_fields: values.booking_fields.map((field) => ({
      key: field.key.trim(),
      label: field.label.trim(),
      type: field.type,
      required: field.required,
      ...(field.type === 'select' ? { options: splitOptions(field.options_text) } : {}),
    })),
  }
}
