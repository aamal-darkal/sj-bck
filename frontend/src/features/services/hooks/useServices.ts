import { useQuery } from '@tanstack/react-query'
import { servicesApi } from '../api/servicesApi'

export const serviceKeys = {
  detail: (id: number) => ['services', 'detail', id] as const,
}

export function useService(id: number) {
  return useQuery({ queryKey: serviceKeys.detail(id), queryFn: () => servicesApi.get(id) })
}
