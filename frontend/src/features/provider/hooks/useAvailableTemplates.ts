import { useQuery } from '@tanstack/react-query'
import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { ServiceTemplate } from '../../templates/types'

async function fetchAvailableTemplates(): Promise<ServiceTemplate[]> {
  const { data } = await api.get<Resource<ServiceTemplate[]>>('/provider/service-templates')
  return data.data
}

/** Templates the provider can create services from: general ones of their category and those of their sub-categories. */
export function useAvailableTemplates() {
  return useQuery({ queryKey: ['provider', 'service-templates'], queryFn: fetchAvailableTemplates })
}
