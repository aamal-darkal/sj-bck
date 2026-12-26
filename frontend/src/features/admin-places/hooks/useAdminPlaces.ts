import { zodResolver } from '@hookform/resolvers/zod'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useSearchParams } from 'react-router'
import { ApiError, isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { hoursErrorPath } from '../../../shared/hours/weeklyHours'
import type { Place } from '../../places/types'
import { adminPlacesApi, type AdminPlaceFilters } from '../api/adminPlacesApi'
import {
  creditsSchema,
  creditsToInput,
  emptyCredits,
  placeSchema,
  placeToValues,
  valuesToPlaceInput,
  type CreditsValues,
  type PlaceValues,
} from '../schemas'

export const adminPlaceKeys = {
  all: ['admin', 'places'] as const,
  list: (filters: AdminPlaceFilters) => [...adminPlaceKeys.all, 'list', filters] as const,
  detail: (id: number) => [...adminPlaceKeys.all, 'detail', id] as const,
}

export function useAdminPlaces() {
  const [searchParams] = useSearchParams()
  const [filters, setFilters] = useState<AdminPlaceFilters>({
    page: 1,
    governorate_id: '',
    is_active: (searchParams.get('is_active') ?? '') as AdminPlaceFilters['is_active'],
    search: '',
  })
  const query = useQuery({ queryKey: adminPlaceKeys.list(filters), queryFn: () => adminPlacesApi.list(filters), placeholderData: keepPreviousData })

  return {
    query,
    filters,
    applyFilters: (changes: Omit<Partial<AdminPlaceFilters>, 'page'>) => setFilters((current) => ({ ...current, ...changes, page: 1 })),
    goToPage: (page: number) => setFilters((current) => ({ ...current, page })),
  }
}

export function useAdminPlace(id: number) {
  return useQuery({ queryKey: adminPlaceKeys.detail(id), queryFn: () => adminPlacesApi.get(id) })
}

/** Saves the returned place into the cache and refreshes the lists. */
function usePlaceMutation<TVariables>(mutationFn: (variables: TVariables) => Promise<Place>) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn,
    onSuccess: async (place) => {
      queryClient.setQueryData(adminPlaceKeys.detail(place.id), place)
      await queryClient.invalidateQueries({ queryKey: [...adminPlaceKeys.all, 'list'] })
    },
  })
}

/** Place details and weekly hours in one form; server row errors on "hours.N" go back to their day and shift. */
export function usePlaceForm(place: Place | null, onSaved: (place: Place) => void) {
  const form = useForm<PlaceValues>({ resolver: zodResolver(placeSchema), defaultValues: placeToValues(place) })
  const mutation = usePlaceMutation(({ input }: ReturnType<typeof valuesToPlaceInput>) =>
    place ? adminPlacesApi.update(place.id, input) : adminPlacesApi.create(input),
  )

  const submit = form.handleSubmit((values) => {
    const request = valuesToPlaceInput(values)

    mutation.mutate(request, {
      onSuccess: (saved) => {
        form.reset(values)
        onSaved(saved)
      },
      onError: (error) => {
        const mapped = isApiError(error)
          ? new ApiError(
              error.message,
              error.status,
              Object.fromEntries(
                Object.entries(error.fieldErrors).map(([field, message]) => [
                  field === 'hours' ? 'is_always_open' : (hoursErrorPath(field, request.hourPaths) ?? field),
                  message,
                ]),
              ),
            )
          : error

        applyServerErrors(mapped, form.setError)
      },
    })
  })

  return { form, submit, isPending: mutation.isPending }
}

export function useDeletePlace() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (place: Place) => adminPlacesApi.remove(place.id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: [...adminPlaceKeys.all, 'list'] }),
  })
}

/** Upload with credits; the file is chosen separately and checked before sending. */
export function useImageUploadForm(placeId: number) {
  const form = useForm<CreditsValues>({ resolver: zodResolver(creditsSchema), defaultValues: emptyCredits })
  const [file, setFile] = useState<File | null>(null)
  const [fileProblem, setFileProblem] = useState<string | null>(null)
  const mutation = usePlaceMutation(({ chosen, credits }: { chosen: File; credits: CreditsValues }) =>
    adminPlacesApi.uploadImage(placeId, chosen, creditsToInput(credits)),
  )

  const submit = form.handleSubmit((credits) => {
    if (!file) {
      setFileProblem('اختر صورة أولاً.')
      return
    }

    mutation.mutate(
      { chosen: file, credits },
      {
        onSuccess: () => {
          form.reset(emptyCredits)
          setFile(null)
        },
        onError: (error) => {
          if (isApiError(error) && error.fieldErrors.image) {
            setFileProblem(error.fieldErrors.image)
          }

          applyServerErrors(error, form.setError)
        },
      },
    )
  })

  const chooseFile = (chosen: File | null) => {
    setFileProblem(chosen && !['image/jpeg', 'image/png', 'image/webp'].includes(chosen.type) ? 'يجب أن تكون الصورة بصيغة JPG أو PNG أو WebP.' : null)
    setFile(chosen)
  }

  return { form, submit, chooseFile, file, fileProblem, isPending: mutation.isPending }
}

export function useCreditsForm(imageId: number, credits: CreditsValues, onDone: () => void) {
  const form = useForm<CreditsValues>({ resolver: zodResolver(creditsSchema), defaultValues: credits })
  const mutation = usePlaceMutation((values: CreditsValues) => adminPlacesApi.updateImage(imageId, creditsToInput(values)))

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, { onSuccess: onDone, onError: (error) => applyServerErrors(error, form.setError) }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useGalleryActions(place: Place) {
  const remove = usePlaceMutation((imageId: number) => adminPlacesApi.removeImage(imageId))
  const setMain = usePlaceMutation((imageId: number) => adminPlacesApi.setMainImage(place.id, imageId))
  const reorder = usePlaceMutation((ids: number[]) => adminPlacesApi.reorderImages(place.id, ids))

  const move = (index: number, direction: -1 | 1) => {
    const ids = (place.images ?? []).map((image) => image.id)
    const target = index + direction

    if (target >= 0 && target < ids.length) {
      ;[ids[index], ids[target]] = [ids[target], ids[index]]
      reorder.mutate(ids)
    }
  }

  return { remove, setMain, reorder, move }
}

