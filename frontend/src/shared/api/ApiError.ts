/** A failed API request, with an Arabic message and, for validation errors, one message per field. */
export class ApiError extends Error {
  readonly status: number | null
  readonly fieldErrors: Record<string, string>
  readonly data: unknown

  constructor(message: string, status: number | null, fieldErrors: Record<string, string> = {}, data: unknown = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.fieldErrors = fieldErrors
    this.data = data
  }
}

export function isApiError(error: unknown): error is ApiError {
  return error instanceof ApiError
}

export function errorMessage(error: unknown): string {
  return isApiError(error) ? error.message : 'حدث خطأ غير متوقع.'
}
