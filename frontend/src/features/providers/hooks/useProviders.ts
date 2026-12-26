import { useQuery } from '@tanstack/react-query'
import { providersApi } from '../api/providersApi'
import type { ProviderFilters } from '../types'

export const providerKeys = {
  list: (filters: ProviderFilters) => ['providers', 'list', filters] as const,
  detail: (id: number) => ['providers', 'detail', id] as const,
}

export function useProvider(id: number, enabled = true) {
  return useQuery({ queryKey: providerKeys.detail(id), queryFn: () => providersApi.get(id), enabled })
}
