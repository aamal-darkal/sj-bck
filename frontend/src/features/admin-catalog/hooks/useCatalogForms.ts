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

type SaveFormOptions<TValues extends FieldValues, TResult> = {
  schema: z.ZodType<TValues, TValues>
  defaultValues: DefaultValues<TValues>
  save: (values: TValues) => Promise<TResult>
  invalidates: QueryKey[]
  onSaved?: (result: TResult) => void
  /** Server fields that have no input in this form are shown as the form error. */
  formFields: string[]
  /** Keep the saved values in the form (edit forms that stay open) instead of clearing it. */
  keepValues?: boolean
  /** Maps a server field key (such as "options.0") onto a form field. */
  mapField?: (field: string) => string
}

/** Create/edit form for a catalog record: Zod validation, save, list refresh and server errors on the fields. */
export function useSaveForm<TValues extends FieldValues, TResult = unknown>({
  schema,
  defaultValues,
  save,
  invalidates,
  onSaved,
  formFields,
  keepValues = false,
  mapField = (field) => field,
}: SaveFormOptions<TValues, TResult>) {
  const form = useForm<TValues>({ resolver: zodResolver(schema), defaultValues })
  const mutation = useCatalogMutation(save, invalidates)

  const submit = form.handleSubmit((values) =>
    mutation.mutate(values, {
      onSuccess: (result) => {
        form.reset(keepValues ? values : defaultValues)
        onSaved?.(result)
      },
      onError: (error) => applyServerErrors(onlyFormFields(error, formFields, mapField), form.setError),
    }),
  )

  return { form, submit, isPending: mutation.isPending }
}

function onlyFormFields(error: unknown, formFields: string[], mapField: (field: string) => string): unknown {
  if (!isApiError(error)) {
    return error
  }

  const entries = Object.entries(error.fieldErrors).map(([field, message]): [string, string] => [mapField(field), message])
  const known = entries.filter(([field]) => formFields.includes(field))
  const unknown = entries.filter(([field]) => !formFields.includes(field))

  if (unknown.length > 0 && known.length === 0) {
    return new ApiError(unknown[0][1], error.status)
  }

  return new ApiError(error.message, error.status, Object.fromEntries(known), error.data)
}
