import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { providerServicesApi } from '../api/providerServicesApi'
import { periodSchema, periodToValues, valuesToPeriodInput, type PeriodValues } from '../periodSchema'
import type { ServicePeriod } from '../types'
import { serviceKeys } from './useProviderServices'

function useRefreshService(serviceId: number) {
  const queryClient = useQueryClient()

  return () => queryClient.invalidateQueries({ queryKey: serviceKeys.detail(serviceId) })
}

/** Add or edit one of the service's periods; overlap errors from the server appear on the start time. */
export function usePeriodForm(serviceId: number, period: ServicePeriod | null, onDone: () => void) {
  const refresh = useRefreshService(serviceId)
  const form = useForm<PeriodValues>({ resolver: zodResolver(periodSchema), defaultValues: periodToValues(period) })

  const mutation = useMutation({
    mutationFn: (values: PeriodValues) =>
      period
        ? providerServicesApi.updatePeriod(period.id, valuesToPeriodInput(values))
        : providerServicesApi.addPeriod(serviceId, valuesToPeriodInput(values)),
    onSuccess: async () => {
      await refresh()
      form.reset(periodToValues(null))
      onDone()
    },
    onError: (error) => applyServerErrors(error, form.setError),
  })

  return { form, submit: form.handleSubmit((values) => mutation.mutate(values)), isPending: mutation.isPending }
}

export function useDeletePeriod(serviceId: number) {
  const refresh = useRefreshService(serviceId)

  return useMutation({ mutationFn: (period: ServicePeriod) => providerServicesApi.removePeriod(period.id), onSuccess: refresh })
}
