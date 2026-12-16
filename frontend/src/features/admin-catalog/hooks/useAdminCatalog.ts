import { useQuery } from '@tanstack/react-query'
import type { Category, ComplaintReason, Interest, SubCategory, TransportMode } from '../../catalog/types'
import { catalogKeys } from '../../catalog/hooks/useCatalog'
import { adminCatalogApi } from '../api/adminCatalogApi'
import { categoryToValues, emptyCategory, valuesToCategoryInput } from '../categoryMapping'
import {
  categorySchema,
  complaintReasonSchema,
  interestSchema,
  subCategorySchema,
  transportModeSchema,
  type ComplaintReasonValues,
  type InterestValues,
  type TransportModeValues,
} from '../schemas'
import { useCatalogMutation, useSaveForm } from './useCatalogForms'

const adminInterestsKey = ['admin', 'interests'] as const

export function useAdminInterests() {
  return useQuery({ queryKey: adminInterestsKey, queryFn: adminCatalogApi.interests.list })
}

export function useCategoryForm(category: Category | null, onSaved: () => void) {
  return useSaveForm({
    schema: categorySchema,
    defaultValues: category ? categoryToValues(category) : emptyCategory,
    save: (values) =>
      category
        ? adminCatalogApi.categories.update(category.id, valuesToCategoryInput(values))
        : adminCatalogApi.categories.create(valuesToCategoryInput(values)),
    invalidates: [catalogKeys.categories],
    onSaved,
    formFields: ['name'],
  })
}

export function useDeleteCategory() {
  return useCatalogMutation((category: Category) => adminCatalogApi.categories.remove(category.id), [catalogKeys.categories])
}

export function useSubCategoryForm(categoryId: number, subCategory: SubCategory | null, onSaved: () => void) {
  return useSaveForm({
    schema: subCategorySchema,
    defaultValues: { name: subCategory?.name ?? '' },
    save: ({ name }) =>
      subCategory ? adminCatalogApi.subCategories.update(subCategory.id, name) : adminCatalogApi.subCategories.create(categoryId, name),
    invalidates: [catalogKeys.categories],
    onSaved,
    formFields: ['name'],
  })
}

export function useDeleteSubCategory() {
  return useCatalogMutation((subCategory: SubCategory) => adminCatalogApi.subCategories.remove(subCategory.id), [catalogKeys.categories])
}

export function useInterestForm(interest: Interest | null, onSaved: () => void) {
  return useSaveForm<InterestValues>({
    schema: interestSchema,
    defaultValues: interest
      ? { short_name: interest.short_name, question_text: interest.question_text, is_active: interest.is_active }
      : { short_name: '', question_text: '', is_active: true },
    save: (values) => (interest ? adminCatalogApi.interests.update(interest.id, values) : adminCatalogApi.interests.create(values)),
    invalidates: [adminInterestsKey],
    onSaved,
    formFields: ['short_name', 'question_text', 'is_active'],
  })
}

export function useTransportModeForm(mode: TransportMode | null, onSaved: () => void) {
  return useSaveForm<TransportModeValues>({
    schema: transportModeSchema,
    defaultValues: { name: mode?.name ?? '', price_per_km: mode?.price_per_km ?? '', capacity: mode ? String(mode.capacity) : '' },
    save: (values) => {
      const input = { name: values.name, price_per_km: Number(values.price_per_km), capacity: Number(values.capacity) }
      return mode ? adminCatalogApi.transportModes.update(mode.id, input) : adminCatalogApi.transportModes.create(input)
    },
    invalidates: [catalogKeys.transportModes],
    onSaved,
    formFields: ['name', 'price_per_km', 'capacity'],
  })
}

export function useDeleteTransportMode() {
  return useCatalogMutation((mode: TransportMode) => adminCatalogApi.transportModes.remove(mode.id), [catalogKeys.transportModes])
}

export function useComplaintReasonForm(reason: ComplaintReason | null, onSaved: () => void) {
  return useSaveForm<ComplaintReasonValues>({
    schema: complaintReasonSchema,
    defaultValues: { label: reason?.label ?? '' },
    save: (values) => (reason ? adminCatalogApi.complaintReasons.update(reason.id, values) : adminCatalogApi.complaintReasons.create(values)),
    invalidates: [catalogKeys.complaintReasons],
    onSaved,
    formFields: ['label'],
  })
}

export function useDeleteComplaintReason() {
  return useCatalogMutation((reason: ComplaintReason) => adminCatalogApi.complaintReasons.remove(reason.id), [catalogKeys.complaintReasons])
}
