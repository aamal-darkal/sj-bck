import type { FieldValues, Path, UseFormSetError } from 'react-hook-form'
import { errorMessage, isApiError } from '../api/ApiError'

/**
 * Copies Laravel 422 field errors onto the form fields (keys such as "trip_types.0.trip_type" map to the same paths),
 * and puts any other failure in the form's root error.
 */
export function applyServerErrors<T extends FieldValues>(error: unknown, setError: UseFormSetError<T>): void {
  if (isApiError(error) && Object.keys(error.fieldErrors).length > 0) {
    for (const [field, message] of Object.entries(error.fieldErrors)) {
      setError(field as Path<T>, { type: 'server', message })
    }

    return
  }

  setError('root.server', { type: 'server', message: errorMessage(error) })
}
