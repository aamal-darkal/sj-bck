import { useQuery } from '@tanstack/react-query'
import { catalogApi } from '../api/catalogApi'

export const catalogKeys = {
  categories: ['catalog', 'categories'] as const,
}

export function useCategories() {
  return useQuery({ queryKey: catalogKeys.categories, queryFn: catalogApi.categories })
}
