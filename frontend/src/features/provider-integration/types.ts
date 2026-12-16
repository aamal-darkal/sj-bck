import type { BookingField, BookingFieldType } from '../../shared/forms/bookingFields'

export const statusMethods = ['GET', 'POST'] as const
export const cancelMethods = ['POST', 'PUT', 'PATCH', 'DELETE'] as const
export const createMethods = ['POST', 'PUT'] as const

export type Integration = {
  base_url: string
  status_path: string
  status_method: (typeof statusMethods)[number]
  cancel_path: string | null
  cancel_method: (typeof cancelMethods)[number]
  has_token: boolean
  updated_at: string | null
}

export const requestFields = ['customer_name', 'customer_email', 'customer_phone', 'start_date', 'end_date', 'persons'] as const

export type RequestField = (typeof requestFields)[number]

export const requestFieldLabels: Record<RequestField, string> = {
  customer_name: 'اسم السائح (customer_name)',
  customer_email: 'بريد السائح (customer_email)',
  customer_phone: 'هاتف السائح، إن وُجد (customer_phone)',
  start_date: 'تاريخ البداية (start_date)',
  end_date: 'تاريخ النهاية (end_date)',
  persons: 'عدد الأشخاص (persons)',
}

export const responseFieldTypes = ['string', 'integer', 'date'] as const

export const responseFieldTypeLabels: Record<(typeof responseFieldTypes)[number], string> = {
  string: 'نص',
  integer: 'عدد صحيح',
  date: 'تاريخ',
}

export const bookingFieldTypes = ['text', 'number', 'date', 'select', 'boolean'] as const satisfies readonly BookingFieldType[]

export const bookingFieldTypeLabels: Record<BookingFieldType, string> = {
  text: 'نص',
  number: 'رقم',
  date: 'تاريخ',
  select: 'قائمة اختيار',
  boolean: 'نعم / لا',
}

/** Keys the platform uses itself, so a booking field of the provider cannot take them. */
export const reservedBookingFieldKeys: string[] = [...requestFields, 'reference', 'status']

export const MAX_BOOKING_FIELDS = 10
export const MAX_BOOKING_FIELD_OPTIONS = 20

export type BookingConfig = {
  create_path: string
  http_method: (typeof createMethods)[number]
  request_fields: RequestField[]
  response_fields: { name: string; type: (typeof responseFieldTypes)[number] }[]
  /** What the provider asks the tourist for besides the fixed fields. */
  booking_fields?: BookingField[]
}

export type ConnectionResult = {
  ok: boolean
  message: string
  http_status: number | null
}
