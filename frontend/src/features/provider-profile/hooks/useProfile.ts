import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm, type DefaultValues, type FieldValues, type Path } from 'react-hook-form'
import type { z } from 'zod'
import { ApiError, isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { authKeys } from '../../auth/hooks/authKeys'
import { profileApi } from '../api/profileApi'
import {
  contactsSchema,
  detailsSchema,
  detailsToInput,
  hoursSchema,
  hoursToValues,
  profileToDetails,
  valuesToHours,
  type ContactsValues,
  type DetailsValues,
  type HoursValues,
} from '../schemas'
import type { FullProfile } from '../types'

const profileKey = ['provider', 'profile'] as const

export function useProfile() {
  return useQuery({ queryKey: profileKey, queryFn: profileApi.get })
}

export function canEditProfile(profile: FullProfile): boolean {
  return profile.account_status !== 'rejected'
}

/** Saves a part of the profile, keeps the cached profile current and refreshes the signed-in user. */
export function useProfileMutation<TVariables>(mutationFn: (variables: TVariables) => Promise<FullProfile>) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn,
    onSuccess: async (profile) => {
      queryClient.setQueryData(profileKey, profile)
      await queryClient.invalidateQueries({ queryKey: authKeys.me })
    },
  })
}

function useSectionForm<TValues extends FieldValues, TVariables>(
  schema: z.ZodType<TValues, TValues>,
  defaultValues: TValues,
  save: (values: TValues) => { variables: TVariables; mapField?: (field: string) => string },
  mutationFn: (variables: TVariables) => Promise<FullProfile>,
) {
  const form = useForm<TValues>({ resolver: zodResolver(schema), defaultValues: defaultValues as DefaultValues<TValues> })
  const mutation = useProfileMutation(mutationFn)

  const submit = form.handleSubmit((values) => {
    const { variables, mapField } = save(values)

    mutation.mutate(variables, {
      onSuccess: () => form.reset(values),
      onError: (error) => {
        const mapped =
          isApiError(error) && mapField
            ? new ApiError(
                error.message,
                error.status,
                Object.fromEntries(Object.entries(error.fieldErrors).map(([field, message]) => [mapField(field), message])),
              )
            : error

        applyServerErrors(mapped, form.setError)
      },
    })
  })

  return { form, submit, isPending: mutation.isPending, isSaved: mutation.isSuccess && !form.formState.isDirty }
}

export function useDetailsForm(profile: FullProfile) {
  return useSectionForm<DetailsValues, ReturnType<typeof detailsToInput>>(
    detailsSchema,
    profileToDetails(profile),
    (values) => ({ variables: detailsToInput(values) }),
    profileApi.updateDetails,
  )
}

export function useContactsForm(profile: FullProfile) {
  return useSectionForm<ContactsValues, ContactsValues['contacts']>(
    contactsSchema,
    { contacts: profile.contacts.map(({ type, value, is_primary, is_public }) => ({ type, value, is_primary, is_public })) },
    (values) => ({ variables: values.contacts }),
    profileApi.updateContacts,
  )
}

/** Server errors on "hours.N.field" go back to the day and shift that produced row N. */
export function useHoursForm(profile: FullProfile) {
  return useSectionForm<HoursValues, ReturnType<typeof valuesToHours>['hours']>(
    hoursSchema,
    hoursToValues(profile.working_hours),
    (values) => {
      const { hours, paths } = valuesToHours(values)

      return {
        variables: hours,
        mapField: (field) => {
          const [, row, name] = field.split('.')
          return paths[Number(row)] && name ? (`${paths[Number(row)]}.${name}` as Path<HoursValues>) : 'root.server'
        },
      }
    },
    profileApi.updateHours,
  )
}
