import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { errorMessage } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { touristProfileApi } from '../api/profileApi'
import { answersToValues, interestsSchema, phoneSchema, valuesToAnswers, type AnswerChoice, type InterestsValues, type PhoneValues } from '../schemas'

export const touristProfileKeys = {
  interests: ['tourist-profile', 'interests'] as const,
  phone: ['tourist-profile', 'phone'] as const,
}

export function useInterestAnswers(enabled = true) {
  return useQuery({ queryKey: touristProfileKeys.interests, queryFn: touristProfileApi.interests, enabled })
}

/** Answers edited inside another form, saved only when they differ from the profile. */
export function useInterestDraft(enabled: boolean) {
  const queryClient = useQueryClient()
  const query = useInterestAnswers(enabled)
  const [edits, setEdits] = useState<Record<string, AnswerChoice>>({})
  const interests = (enabled && query.data) || []
  const saved = answersToValues(interests).answers
  const values = { ...saved, ...edits }

  const change = (id: number, choice: AnswerChoice) => setEdits((current) => ({ ...current, [id]: choice }))

  const save = async () => {
    if (Object.keys(saved).every((id) => saved[id] === values[id])) {
      return
    }

    queryClient.setQueryData(touristProfileKeys.interests, await touristProfileApi.saveInterests(valuesToAnswers({ answers: values })))
  }

  return { interests, values, change, save }
}

export type InterestDraft = ReturnType<typeof useInterestDraft>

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
