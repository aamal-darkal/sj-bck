import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { DataType, ServiceTemplate, TemplateField } from '../../templates/types'

export type TemplateInput = {
  category_id: number
  sub_category_id: number | null
  name: string
  description: string | null
  requires_location: boolean
}

export type FieldInput = {
  field_key: string
  label: string
  description: string | null
  data_type: DataType
  is_required: boolean
  options: string[] | null
}

export const adminTemplatesApi = {
  async list(categoryId: number | null): Promise<ServiceTemplate[]> {
    const { data } = await api.get<Resource<ServiceTemplate[]>>('/admin/service-templates', {
      params: { category_id: categoryId ?? undefined },
    })
    return data.data
  },
  async get(id: number): Promise<ServiceTemplate> {
    const { data } = await api.get<Resource<ServiceTemplate>>(`/admin/service-templates/${id}`)
    return data.data
  },
  async create(input: TemplateInput): Promise<ServiceTemplate> {
    const { data } = await api.post<Resource<ServiceTemplate>>('/admin/service-templates', input)
    return data.data
  },
  async update(id: number, input: TemplateInput): Promise<ServiceTemplate> {
    const { data } = await api.put<Resource<ServiceTemplate>>(`/admin/service-templates/${id}`, input)
    return data.data
  },
  async remove(id: number): Promise<void> {
    await api.delete(`/admin/service-templates/${id}`)
  },
  async addField(templateId: number, input: FieldInput): Promise<TemplateField> {
    const { data } = await api.post<Resource<TemplateField>>(`/admin/service-templates/${templateId}/fields`, input)
    return data.data
  },
  async updateField(id: number, input: FieldInput): Promise<TemplateField> {
    const { data } = await api.put<Resource<TemplateField>>(`/admin/template-fields/${id}`, input)
    return data.data
  },
  async removeField(id: number): Promise<void> {
    await api.delete(`/admin/template-fields/${id}`)
  },
  async reorderFields(templateId: number, fieldIds: number[]): Promise<ServiceTemplate> {
    const { data } = await api.put<Resource<ServiceTemplate>>(`/admin/service-templates/${templateId}/field-order`, { field_ids: fieldIds })
    return data.data
  },
}
