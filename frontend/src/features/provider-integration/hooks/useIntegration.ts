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
  integrationSchema,
  integrationToValues,
  removeTokenInput,
  valuesToBookingConfigInput,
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
export type SaveNotice = { message: string; warning: string | null }

/**
 * The settings form. A saved token is never shown: the field opens empty only when the provider chooses to
 * replace it (isEditingToken), and stays out of the request otherwise, which keeps the saved token.
 */
export function useIntegrationForm(integration: Integration | null, onSaved: (notice: SaveNotice) => void) {
  const queryClient = useQueryClient()
  const [isEditingToken, setIsEditingToken] = useState(false)
  const form = useForm<IntegrationValues>({
    resolver: zodResolver(integrationSchema),
    defaultValues: integrationToValues(integration),
  })
  const store = async (saved: Integration) => {
    queryClient.setQueryData(integrationKey, saved)
    await queryClient.invalidateQueries({ queryKey: serviceKeys.all })
  }
  const mutation = useMutation({ mutationFn: (values: IntegrationValues) => integrationApi.save(valuesToIntegrationInput(values)) })
  const removeToken = useMutation({ mutationFn: (current: Integration) => integrationApi.save(removeTokenInput(current)) })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: async ({ integration: saved, warning }) => {
        await store(saved)
        form.reset(integrationToValues(saved))
        setIsEditingToken(false)
        onSaved({ message: 'تم حفظ إعدادات ربط الحجز.', warning })
      },
      onError: (error) => applyServerErrors(error, form.setError),
    }),
  )

  const showsTokenField = integration === null || !integration.has_token || isEditingToken

  return {
    form,
    submit,
    isPending: mutation.isPending,
    showsTokenField,
    editToken: () => setIsEditingToken(true),
    cancelTokenEdit: () => {
      form.setValue('auth_token', '')
      form.clearErrors('auth_token')
      setIsEditingToken(false)
    },
    removeToken: () =>
      integration &&
      removeToken.mutate(integration, {
        onSuccess: async ({ integration: saved }) => {
          await store(saved)
          onSaved({ message: 'تمت إزالة رمز المصادقة.', warning: null })
        },
      }),
    isRemovingToken: removeToken.isPending,
    removeTokenError: removeToken.error,
  }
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
  const mutation = useMutation({ mutationFn: (values: BookingConfigValues) => integrationApi.saveBookingConfig(serviceId, valuesToBookingConfigInput(values)) })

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
