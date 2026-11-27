import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { serviceKeys } from '../../provider-services/hooks/useProviderServices'
import { integrationApi } from '../api/integrationApi'
import {
  bookingConfigSchema,
  bookingConfigToValues,
  buildIntegrationSchema,
  integrationToValues,
  valuesToIntegrationInput,
  type BookingConfigValues,
  type IntegrationValues,
} from '../schemas'
import type { BookingConfig, Integration } from '../types'

const integrationKey = ['provider-integration'] as const
const bookingConfigKey = (serviceId: number) => ['provider-integration', 'booking-config', serviceId] as const

export function useIntegration() {
  return useQuery({ queryKey: integrationKey, queryFn: integrationApi.get })
}

/** onSaved gets the server warning, if any; the page keeps it because the form remounts with the saved values. */
export function useIntegrationForm(integration: Integration | null, onSaved: (warning: string | null) => void) {
  const queryClient = useQueryClient()
  const form = useForm<IntegrationValues>({
    resolver: zodResolver(buildIntegrationSchema(integration?.has_token ?? false)),
    defaultValues: integrationToValues(integration),
  })
  const mutation = useMutation({ mutationFn: (values: IntegrationValues) => integrationApi.save(valuesToIntegrationInput(values)) })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: async ({ integration: saved, warning: savedWarning }) => {
        queryClient.setQueryData(integrationKey, saved)
        await queryClient.invalidateQueries({ queryKey: serviceKeys.all })
        form.reset(integrationToValues(saved))
        onSaved(savedWarning)
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useDeleteIntegration() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: integrationApi.remove,
    onSuccess: async () => {
      queryClient.setQueryData(integrationKey, null)
      await queryClient.invalidateQueries({ queryKey: serviceKeys.all })
    },
  })
}

export function useTestConnection() {
  return useMutation({ mutationFn: integrationApi.test })
}

export function useBookingConfig(serviceId: number) {
  return useQuery({ queryKey: bookingConfigKey(serviceId), queryFn: () => integrationApi.getBookingConfig(serviceId) })
}

export function useBookingConfigForm(serviceId: number, config: BookingConfig | null) {
  const queryClient = useQueryClient()
  const [savedAt, setSavedAt] = useState<number | null>(null)
  const form = useForm<BookingConfigValues>({ resolver: zodResolver(bookingConfigSchema), defaultValues: bookingConfigToValues(config) })
  const mutation = useMutation({ mutationFn: (values: BookingConfigValues) => integrationApi.saveBookingConfig(serviceId, values) })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: async (saved) => {
        queryClient.setQueryData(bookingConfigKey(serviceId), saved)
        await queryClient.invalidateQueries({ queryKey: serviceKeys.all })
        form.reset(bookingConfigToValues(saved))
        setSavedAt(Date.now())
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending, savedAt }
}

export function useDeleteBookingConfig(serviceId: number) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: () => integrationApi.removeBookingConfig(serviceId),
    onSuccess: async () => {
      queryClient.setQueryData(bookingConfigKey(serviceId), null)
      await queryClient.invalidateQueries({ queryKey: serviceKeys.all })
    },
  })
}
