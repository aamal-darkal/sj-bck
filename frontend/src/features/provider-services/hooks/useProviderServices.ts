import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm, type Resolver } from 'react-hook-form'
import { isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { useAuth } from '../../auth/hooks/AuthContext'
import type { ServiceTemplate } from '../../templates/types'
import { providerServicesApi } from '../api/providerServicesApi'
import { buildServiceSchema, formValuesToInput, serviceToFormValues, type ServiceFormValues } from '../serviceSchema'
import type { ProviderService } from '../types'

export const serviceKeys = {
  all: ['provider', 'services'] as const,
  detail: (id: number) => [...serviceKeys.all, id] as const,
}

export function useServices() {
  return useQuery({ queryKey: serviceKeys.all, queryFn: providerServicesApi.list })
}

export function useService(id: number) {
  return useQuery({ queryKey: serviceKeys.detail(id), queryFn: () => providerServicesApi.get(id) })
}

function useServiceMutation<TVariables, TResult>(mutationFn: (variables: TVariables) => Promise<TResult>) {
  const queryClient = useQueryClient()

  return useMutation({ mutationFn, onSuccess: () => queryClient.invalidateQueries({ queryKey: serviceKeys.all }) })
}

/**
 * Create or edit form whose fields come from the template. A new service starts at the provider's own location.
 */
export function useServiceForm(template: ServiceTemplate, service: ProviderService | null, onSaved: (service: ProviderService) => void) {
  const { user } = useAuth()
  const location = { latitude: user?.provider?.latitude ?? null, longitude: user?.provider?.longitude ?? null }
  const form = useForm<ServiceFormValues>({
    resolver: zodResolver(buildServiceSchema(template)) as Resolver<ServiceFormValues>,
    defaultValues: serviceToFormValues(template, service, location),
  })

  const mutation = useServiceMutation((values: ServiceFormValues) => {
    const input = formValuesToInput(template, values)

    return service ? providerServicesApi.update(service.id, input) : providerServicesApi.create({ ...input, template_id: template.id })
  })

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: onSaved,
      onError: (error) => {
        // An error on "values" itself (unknown fields) has no input, so it becomes the form error.
        if (isApiError(error) && error.fieldErrors.values) {
          form.setError('root.server', { type: 'server', message: error.fieldErrors.values })
        }

        applyServerErrors(error, form.setError)
      },
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

export function useSetVisibility() {
  return useServiceMutation(({ service, isVisible }: { service: ProviderService; isVisible: boolean }) =>
    providerServicesApi.setVisibility(service.id, isVisible),
  )
}

export function useDeleteService() {
  return useServiceMutation((service: ProviderService) => providerServicesApi.remove(service.id))
}
