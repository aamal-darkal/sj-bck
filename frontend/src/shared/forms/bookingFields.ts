import { z } from 'zod'

export type BookingFieldType = 'text' | 'number' | 'date' | 'select' | 'boolean'

/** A field a provider asks the tourist for when booking one of its services. */
export type BookingField = {
  key: string
  label: string
  type: BookingFieldType
  required: boolean
  options?: string[]
}

/** The form's values for those fields, by key: checkboxes hold booleans, every other input a string. */
export type BookingAnswerValues = Record<string, string | boolean>

/** What a booking keeps of one answer, as it was when the booking was made. */
export type BookingAnswer = { key: string; label: string; type: BookingFieldType; value: string | number | boolean }

export const MAX_TEXT_LENGTH = 500

const requiredMessage = 'هذا الحقل مطلوب.'

function fieldSchema(field: BookingField): z.ZodType<string | boolean> {
  if (field.type === 'boolean') {
    return z.boolean()
  }

  const accepts = (value: string): boolean => {
    switch (field.type) {
      case 'number':
        return /^-?\d+(\.\d+)?$/.test(value)
      case 'date':
        return /^\d{4}-\d{2}-\d{2}$/.test(value)
      case 'select':
        return (field.options ?? []).includes(value)
      default:
        return value.length <= MAX_TEXT_LENGTH
    }
  }
  const invalidMessage = {
    number: 'أدخل رقماً صحيحاً.',
    date: 'اختر تاريخاً.',
    select: 'اختر أحد الخيارات.',
    text: `أقصى طول ${MAX_TEXT_LENGTH} حرفاً.`,
  }[field.type]

  return z
    .string()
    .refine((value) => (field.required ? value.trim() !== '' : true), requiredMessage)
    .refine((value) => value.trim() === '' || accepts(value.trim()), invalidMessage)
}

/** The rules of a service's booking fields: the required ones need a value and each value must fit its type. */
export function buildAnswersSchema(fields: BookingField[]) {
  return z.object(Object.fromEntries(fields.map((field) => [field.key, fieldSchema(field)])))
}

export function answerDefaults(fields: BookingField[]): BookingAnswerValues {
  return Object.fromEntries(fields.map((field) => [field.key, field.type === 'boolean' ? false : '']))
}

/** The answers to send: an empty optional field is left out and text is trimmed. */
export function answersToInput(fields: BookingField[], values: BookingAnswerValues): BookingAnswerValues {
  const input: BookingAnswerValues = {}

  for (const field of fields) {
    const value = values[field.key]

    if (typeof value === 'boolean') {
      input[field.key] = value
    } else if (typeof value === 'string' && value.trim() !== '') {
      input[field.key] = value.trim()
    }
  }

  return input
}

/** An answer as shown in a booking: yes/no for a checkbox, the value otherwise. */
export function formatAnswer(answer: BookingAnswer): string {
  return typeof answer.value === 'boolean' ? (answer.value ? 'نعم' : 'لا') : String(answer.value)
}
