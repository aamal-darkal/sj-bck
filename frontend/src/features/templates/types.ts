export const dataTypes = ['text', 'number', 'boolean', 'date', 'time', 'select', 'url'] as const

export type DataType = (typeof dataTypes)[number]

export const dataTypeLabels: Record<DataType, string> = {
  text: 'نص',
  number: 'رقم',
  boolean: 'نعم / لا',
  date: 'تاريخ',
  time: 'وقت',
  select: 'قائمة خيارات',
  url: 'رابط',
}

export type TemplateField = {
  id: number
  field_key: string
  label: string
  description: string | null
  data_type: DataType
  is_required: boolean
  options: string[] | null
  sort_order: number
  is_in_use?: boolean
}

export type ServiceTemplate = {
  id: number
  category_id: number
  category_name?: string
  sub_category_id: number | null
  sub_category_name?: string | null
  name: string
  description: string | null
  requires_location: boolean
  /** Sent to providers only: its services must describe their treatment. */
  requires_treatment?: boolean
  fields_count?: number
  services_count?: number
  fields?: TemplateField[]
}
