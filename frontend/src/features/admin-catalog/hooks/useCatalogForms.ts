import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient, type QueryKey } from '@tanstack/react-query'
import { useForm, type DefaultValues, type FieldValues } from 'react-hook-form'
import type { z } from 'zod'
import { ApiError, isApiError } from '../../../shared/api/ApiError'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'

/** A mutation that refreshes the given lists once it succeeds. */
export function useCatalogMutation<TVariables, TResult>(mutationFn: (variables: TVariables) => Promise<TResult>, invalidates: QueryKey[]) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn,
    onSuccess: () => Promise.all(invalidates.map((queryKey) => queryClient.invalidateQueries({ queryKey }))),
  })
}

type SaveFormOptions<TValues extends FieldValues> = {
  schema: z.ZodType<TValues, TValues>
  defaultValues: DefaultValues<TValues>
  save: (values: TValues) => Promise<unknown>
  invalidates: QueryKey[]
  onSaved?: () => void
  /** Server fields that have no input in this form are shown as the form error. */
  formFields: string[]
}

/** Create/edit form for a catalog record: Zod validation, save, list refresh and server errors on the fields. */
export function useSaveForm<TValues extends FieldValues>({ schema, defaultValues, save, invalidates, onSaved, formFields }: SaveFormOptions<TValues>) {
  const form = useForm<TValues>({ resolver: zodResolver(schema), defaultValues })
  const mutation = useCatalogMutation(save, invalidates)

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: () => {
        form.reset(defaultValues)
        onSaved?.()
      },
      onError: (error) => applyServerErrors(onlyFormFields(error, formFields), form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

function onlyFormFields(error: unknown, formFields: string[]): unknown {
  if (!isApiError(error)) {
    return error
  }

  const known = Object.entries(error.fieldErrors).filter(([field]) => formFields.includes(field))
  const unknown = Object.entries(error.fieldErrors).filter(([field]) => !formFields.includes(field))

  if (unknown.length > 0 && known.length === 0) {
    return new ApiError(unknown[0][1], error.status)
  }

  return new ApiError(error.message, error.status, Object.fromEntries(known), error.data)
}
