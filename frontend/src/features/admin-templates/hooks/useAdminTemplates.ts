import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { useCatalogMutation, useSaveForm } from '../../admin-catalog/hooks/useCatalogForms'
import type { ServiceTemplate, TemplateField } from '../../templates/types'
import { adminTemplatesApi, type FieldInput, type TemplateInput } from '../api/adminTemplatesApi'
import { fieldSchema, optionLines, templateSchema, type FieldValues, type TemplateValues } from '../schemas'

export const templateKeys = {
  all: ['admin', 'service-templates'] as const,
  list: (categoryId: number | null) => [...templateKeys.all, 'list', categoryId] as const,
  detail: (id: number) => [...templateKeys.all, 'detail', id] as const,
}

export function useTemplates() {
  const [categoryId, setCategoryId] = useState<number | null>(null)
  const query = useQuery({ queryKey: templateKeys.list(categoryId), queryFn: () => adminTemplatesApi.list(categoryId) })

  return { query, categoryId, setCategoryId }
}

export function useTemplate(id: number) {
  return useQuery({ queryKey: templateKeys.detail(id), queryFn: () => adminTemplatesApi.get(id) })
}

function toTemplateInput(values: TemplateValues): TemplateInput {
  return {
    category_id: Number(values.category_id),
    sub_category_id: values.sub_category_id ? Number(values.sub_category_id) : null,
    name: values.name,
    description: values.description.trim() || null,
    requires_location: values.requires_location,
  }
}

export function useTemplateForm(template: ServiceTemplate | null, onSaved: (template: ServiceTemplate) => void) {
  return useSaveForm<TemplateValues, ServiceTemplate>({
    schema: templateSchema,
    defaultValues: {
      category_id: template ? String(template.category_id) : '',
      sub_category_id: template?.sub_category_id ? String(template.sub_category_id) : '',
      name: template?.name ?? '',
      description: template?.description ?? '',
      requires_location: template?.requires_location ?? true,
    },
    save: (values) =>
      template ? adminTemplatesApi.update(template.id, toTemplateInput(values)) : adminTemplatesApi.create(toTemplateInput(values)),
    invalidates: [templateKeys.all],
    onSaved,
    formFields: ['category_id', 'sub_category_id', 'name', 'description', 'requires_location'],
    keepValues: template !== null,
  })
}

export function useDeleteTemplate() {
  return useCatalogMutation((template: ServiceTemplate) => adminTemplatesApi.remove(template.id), [templateKeys.all])
}

function toFieldInput(values: FieldValues): FieldInput {
  return {
    field_key: values.field_key,
    label: values.label,
    description: values.description.trim() || null,
    data_type: values.data_type,
    is_required: values.is_required,
    options: values.data_type === 'select' ? optionLines(values.options) : null,
  }
}

export function useFieldForm(templateId: number, field: TemplateField | null, onDone: () => void) {
  return useSaveForm<FieldValues, TemplateField>({
    schema: fieldSchema,
    defaultValues: {
      field_key: field?.field_key ?? '',
      label: field?.label ?? '',
      description: field?.description ?? '',
      data_type: field?.data_type ?? 'text',
      is_required: field?.is_required ?? false,
      options: field?.options?.join('\n') ?? '',
    },
    save: (values) =>
      field ? adminTemplatesApi.updateField(field.id, toFieldInput(values)) : adminTemplatesApi.addField(templateId, toFieldInput(values)),
    invalidates: [templateKeys.all],
    onSaved: onDone,
    formFields: ['field_key', 'label', 'description', 'data_type', 'is_required', 'options'],
    mapField: (key) => (key.startsWith('options.') ? 'options' : key),
  })
}

export function useDeleteField() {
  return useCatalogMutation((field: TemplateField) => adminTemplatesApi.removeField(field.id), [templateKeys.all])
}

/** Moves a field one place up or down and saves the whole new order. */
export function useMoveField(template: ServiceTemplate) {
  const mutation = useCatalogMutation((ids: number[]) => adminTemplatesApi.reorderFields(template.id, ids), [templateKeys.all])
  const fields = template.fields ?? []

  const move = (index: number, direction: -1 | 1) => {
    const target = index + direction

    if (target < 0 || target >= fields.length) {
      return
    }

    const ids = fields.map((field) => field.id)
    ;[ids[index], ids[target]] = [ids[target], ids[index]]
    mutation.mutate(ids)
  }

  return { move, ...mutation }
}
