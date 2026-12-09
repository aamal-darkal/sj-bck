import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { errorMessage } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { touristProfileApi } from '../api/profileApi'
import { interestsSchema, phoneSchema, valuesToAnswers, type InterestsValues, type PhoneValues } from '../schemas'

export const touristProfileKeys = {
  interests: ['tourist-profile', 'interests'] as const,
  phone: ['tourist-profile', 'phone'] as const,
}

export function useInterestAnswers(enabled = true) {
  return useQuery({ queryKey: touristProfileKeys.interests, queryFn: touristProfileApi.interests, enabled })
}

export function usePhone() {
  return useQuery({ queryKey: touristProfileKeys.phone, queryFn: touristProfileApi.phone })
}

export function useInterestsForm(initial: InterestsValues) {
  const queryClient = useQueryClient()
  const form = useForm<InterestsValues>({ resolver: zodResolver(interestsSchema), values: initial })
  const mutation = useMutation({
    mutationFn: (values: InterestsValues) => touristProfileApi.saveInterests(valuesToAnswers(values)),
    onSuccess: (interests) => queryClient.setQueryData(touristProfileKeys.interests, interests),
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, { onError: (error) => form.setError('root.server', { type: 'server', message: errorMessage(error) }) }),
  )

  return { form, submit, isPending: mutation.isPending, isSaved: mutation.isSuccess }
}

export function usePhoneForm(savedValue: string) {
  const queryClient = useQueryClient()
  const form = useForm<PhoneValues>({ resolver: zodResolver(phoneSchema), values: { value: savedValue } })
  const mutation = useMutation({
    mutationFn: (values: PhoneValues) => touristProfileApi.savePhone(values.value === '' ? null : values.value),
    onSuccess: (phone) => queryClient.setQueryData(touristProfileKeys.phone, phone),
  })

  const submit = form.handleSubmit((values) => mutation.mutate(values, { onError: (error) => applyServerErrors(error, form.setError) }))

  return { form, submit, isPending: mutation.isPending, isSaved: mutation.isSuccess }
}
