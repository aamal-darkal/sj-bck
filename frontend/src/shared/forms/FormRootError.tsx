import type { FieldErrors } from 'react-hook-form'
import { Alert } from '../ui'

/** Shows a form's non-field error (set by applyServerErrors under root.server). */
export function FormRootError({ errors }: { errors: FieldErrors }) {
  const message = errors.root?.server?.message

  return message ? <Alert tone="danger">{message}</Alert> : null
}
