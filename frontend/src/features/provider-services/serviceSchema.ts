import { z } from 'zod'
import { activityLevels, type ActivityLevel } from '../../shared/activity/activity'
import { isInsideSyria, outsideSyriaMessage } from '../../shared/geo/syria'
import type { ServiceTemplate, TemplateField } from '../templates/types'
import type { ServiceInput } from './api/providerServicesApi'
import { pricingUnits, type FieldValue, type ProviderService } from './types'

/** Form values: inputs hold strings, checkboxes hold booleans; values are keyed by field key. */
export type ServiceFormValues = {
  name: string
  price: string
  pricing_unit: string
  governorate_id: string
  latitude: string
  longitude: string
  estimated_duration_minutes: string
  activity_level: string
  treatment_phases: { days: string; max_activity: string }[]
  interest_ids: string[]
  values: Record<string, string | boolean>
}

export const maxPhases = 10

/** The form value of a phase that allows no activity (null in the API). */
export const noActivity = 'none'

export const emptyPhase = { days: '', max_activity: '' }

const phaseSchema = z.object({
  days: z.string().trim().refine((value) => /^\d+$/.test(value) && Number(value) >= 1 && Number(value) <= 365, 'أدخل عدد أيام بين 1 و365.'),
  max_activity: z.enum([noActivity, ...activityLevels], 'اختر أعلى نشاط مسموح.'),
})

const decimal = /^\d+(\.\d{1,2})?$/

function isUrl(value: string): boolean {
  try {
    new URL(value)
    return true
  } catch {
    return false
  }
}

/** One Zod rule per template field, matching the backend's checks for its data type. */
function fieldRule(field: TemplateField): z.ZodType<string | boolean> {
  if (field.data_type === 'boolean') {
    return z.boolean()
  }

  const required = `حقل ${field.label} مطلوب.`
  const checks: Record<string, [(value: string) => boolean, string]> = {
    number: [(value) => !Number.isNaN(Number(value)), `يجب أن يكون ${field.label} رقماً.`],
    date: [(value) => /^\d{4}-\d{2}-\d{2}$/.test(value), `يجب أن يكون ${field.label} تاريخاً صحيحاً.`],
    time: [(value) => /^\d{2}:\d{2}$/.test(value), `يجب أن يكون ${field.label} وقتاً صحيحاً.`],
    url: [isUrl, `يجب أن يكون ${field.label} رابطاً صحيحاً.`],
    select: [(value) => (field.options ?? []).includes(value), `اختر قيمة صحيحة لـ ${field.label}.`],
    text: [(value) => value.length <= 2000, `يجب ألا يتجاوز ${field.label} 2000 حرف.`],
  }
  const [isValid, message] = checks[field.data_type]

  return z
    .string()
    .trim()
    .refine((value) => !field.is_required || value !== '', required)
    .refine((value) => value === '' || isValid(value), message)
}

export function buildServiceSchema(template: ServiceTemplate) {
  const locationMessage = 'الموقع مطلوب لهذه الخدمة.'

  return z
    .object({
      name: z.string().trim().min(1, 'حقل اسم الخدمة مطلوب.').max(255),
      price: z.string().trim().regex(decimal, 'أدخل سعراً صحيحاً بمنزلتين عشريتين على الأكثر.'),
      pricing_unit: z.enum(pricingUnits, 'يرجى اختيار وحدة التسعير.'),
      governorate_id: z.string(),
      latitude: z.string(),
      longitude: z.string(),
      estimated_duration_minutes: z.string().trim().refine((value) => value === '' || /^\d+$/.test(value), 'أدخل عدد دقائق صحيحاً.'),
      activity_level: z.enum(['', ...activityLevels]),
      treatment_phases: z.array(phaseSchema),
      interest_ids: z.array(z.string()),
      values: z.object(Object.fromEntries((template.fields ?? []).map((field) => [field.field_key, fieldRule(field)]))),
    })
    .superRefine((values, context) => {
      const hasBoth = values.latitude !== '' && values.longitude !== ''

      if (template.requires_location && !hasBoth) {
        context.addIssue({ code: 'custom', path: ['latitude'], message: locationMessage })
      } else if ((values.latitude === '') !== (values.longitude === '')) {
        context.addIssue({ code: 'custom', path: ['latitude'], message: 'حدد الموقع على الخريطة أو أزله.' })
      } else if (hasBoth && !isInsideSyria({ latitude: Number(values.latitude), longitude: Number(values.longitude) })) {
        context.addIssue({ code: 'custom', path: ['latitude'], message: outsideSyriaMessage })
      }
    })
}

function toFormValue(field: TemplateField, value: FieldValue | undefined): string | boolean {
  if (field.data_type === 'boolean') {
    return value === true
  }

  return value === null || value === undefined ? '' : String(value)
}

/** A medical service always has at least one phase to fill in. */
function phasesToFormValues(service: ProviderService | null): ServiceFormValues['treatment_phases'] {
  const phases = service?.treatment_phases ?? []

  return phases.length > 0 ? phases.map((phase) => ({ days: String(phase.days), max_activity: phase.max_activity ?? noActivity })) : [emptyPhase]
}

export function serviceToFormValues(
  template: ServiceTemplate,
  service: ProviderService | null,
  provider: { governorate_id?: number | null; latitude?: string | null; longitude?: string | null } | null | undefined,
): ServiceFormValues {
  return {
    name: service?.name ?? '',
    price: service?.price ?? '',
    pricing_unit: service?.pricing_unit ?? '',
    governorate_id: (service?.governorate_id ?? provider?.governorate_id)?.toString() ?? '',
    latitude: service?.latitude ?? provider?.latitude ?? '',
    longitude: service?.longitude ?? provider?.longitude ?? '',
    estimated_duration_minutes: service?.estimated_duration_minutes?.toString() ?? '',
    activity_level: service?.activity_level ?? '',
    treatment_phases: template.requires_treatment ? phasesToFormValues(service) : [],
    interest_ids: (service?.interest_ids ?? []).map(String),
    values: Object.fromEntries((template.fields ?? []).map((field) => [field.field_key, toFormValue(field, service?.values?.[field.field_key])])),
  }
}

function toFieldValue(field: TemplateField, value: string | boolean | undefined): FieldValue {
  if (typeof value === 'boolean') {
    return value
  }

  if (value === undefined || value.trim() === '') {
    return null
  }

  return field.data_type === 'number' ? Number(value) : value.trim()
}

const optionalNumber = (value: string): number | null => (value.trim() === '' ? null : Number(value))

export function formValuesToInput(template: ServiceTemplate, values: ServiceFormValues): ServiceInput {
  return {
    name: values.name.trim(),
    price: Number(values.price),
    pricing_unit: values.pricing_unit as ServiceInput['pricing_unit'],
    governorate_id: optionalNumber(values.governorate_id),
    latitude: optionalNumber(values.latitude),
    longitude: optionalNumber(values.longitude),
    estimated_duration_minutes: optionalNumber(values.estimated_duration_minutes),
    activity_level: values.activity_level === '' ? null : (values.activity_level as ActivityLevel),
    ...(template.requires_treatment && {
      treatment_phases: values.treatment_phases.map((phase) => ({
        days: Number(phase.days),
        max_activity: phase.max_activity === noActivity ? null : (phase.max_activity as ActivityLevel),
      })),
    }),
    interest_ids: values.interest_ids.map(Number),
    values: Object.fromEntries((template.fields ?? []).map((field) => [field.field_key, toFieldValue(field, values.values[field.field_key])])),
  }
}
