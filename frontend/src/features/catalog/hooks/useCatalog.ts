import { useQuery } from '@tanstack/react-query'
import { catalogApi } from '../api/catalogApi'

export const catalogKeys = {
  categories: ['catalog', 'categories'] as const,
  interests: ['catalog', 'interests'] as const,
  transportModes: ['catalog', 'transport-modes'] as const,
  complaintReasons: ['catalog', 'complaint-reasons'] as const,
}

export function useCategories() {
  return useQuery({ queryKey: catalogKeys.categories, queryFn: catalogApi.categories })
}

/** Active interests only (the public list). */
export function useInterests() {
  return useQuery({ queryKey: catalogKeys.interests, queryFn: catalogApi.interests })
}

export function useTransportModes() {
  return useQuery({ queryKey: catalogKeys.transportModes, queryFn: catalogApi.transportModes })
}

export function useComplaintReasons() {
  return useQuery({ queryKey: catalogKeys.complaintReasons, queryFn: catalogApi.complaintReasons })
}
