import type { ActivityLevel, TreatmentPhase } from '../../../shared/activity/activity'
import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { FieldValue, PeriodKind, PricingUnit, ProviderService, ServicePeriod } from '../types'

export type ServiceInput = {
  template_id?: number
  name: string
  price: number
  pricing_unit: PricingUnit
  governorate_id: number | null
  latitude: number | null
  longitude: number | null
  estimated_duration_minutes: number | null
  activity_level: ActivityLevel | null
  /** Only for templates that require a treatment. */
  treatment_phases?: TreatmentPhase[]
  interest_ids: number[]
  values: Record<string, FieldValue>
}

export type PeriodInput = {
  kind: PeriodKind
  day_of_week: number | null
  start_date: string | null
  end_date: string | null
  start_time: string
  end_time: string
  note: string | null
}

export const providerServicesApi = {
  async list(): Promise<ProviderService[]> {
    const { data } = await api.get<Resource<ProviderService[]>>('/provider/services')
    return data.data
  },
  async get(id: number): Promise<ProviderService> {
    const { data } = await api.get<Resource<ProviderService>>(`/provider/services/${id}`)
    return data.data
  },
  async create(input: ServiceInput): Promise<ProviderService> {
    const { data } = await api.post<Resource<ProviderService>>('/provider/services', input)
    return data.data
  },
  async update(id: number, input: ServiceInput): Promise<ProviderService> {
    const { data } = await api.put<Resource<ProviderService>>(`/provider/services/${id}`, input)
    return data.data
  },
  async setVisibility(id: number, isVisible: boolean): Promise<ProviderService> {
    const { data } = await api.patch<Resource<ProviderService>>(`/provider/services/${id}/visibility`, { is_visible: isVisible })
    return data.data
  },
  async remove(id: number): Promise<void> {
    await api.delete(`/provider/services/${id}`)
  },
  async addPeriod(serviceId: number, input: PeriodInput): Promise<ServicePeriod> {
    const { data } = await api.post<Resource<ServicePeriod>>(`/provider/services/${serviceId}/periods`, input)
    return data.data
  },
  async updatePeriod(id: number, input: PeriodInput): Promise<ServicePeriod> {
    const { data } = await api.put<Resource<ServicePeriod>>(`/provider/periods/${id}`, input)
    return data.data
  },
  async removePeriod(id: number): Promise<void> {
    await api.delete(`/provider/periods/${id}`)
  },
}
