import axios, { isAxiosError } from 'axios'
import { ApiError } from './ApiError'
import { tokenStorage } from './tokenStorage'

type LaravelErrorBody = {
  message?: string
  errors?: Record<string, string[]>
  reason?: string
}

const statusMessages: Record<number, string> = {
  401: 'يرجى تسجيل الدخول.',
  403: 'ليست لديك صلاحية لهذا الإجراء.',
  404: 'العنصر المطلوب غير موجود.',
  409: 'لا يمكن تنفيذ هذا الإجراء.',
  422: 'يرجى تصحيح الحقول المظللة.',
  429: 'طلبات كثيرة. يرجى المحاولة بعد قليل.',
}

/** Only these statuses carry the backend's own Arabic explanation; the others come from the framework in English. */
const serverExplainedStatuses = [403, 409]

let unauthorizedHandler: () => void = () => {}

/** Registers what happens when the API answers 401 (the auth state logs the user out). */
export function onUnauthorized(handler: () => void): void {
  unauthorizedHandler = handler
}

let emailUnverifiedHandler: () => void = () => {}

/** Registers what happens when the API refuses a request because the email is not verified yet. */
export function onEmailUnverified(handler: () => void): void {
  emailUnverifiedHandler = handler
}

/** The single HTTP client for the backend API. All requests go through it. */
export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '/api',
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  const token = tokenStorage.get()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

api.interceptors.response.use(
  (response) => response,
  (error: unknown) => Promise.reject(toApiError(error)),
)

export function toApiError(error: unknown): ApiError {
  if (!isAxiosError<LaravelErrorBody>(error)) {
    return new ApiError('حدث خطأ غير متوقع.', null)
  }

  if (!error.response) {
    return new ApiError('تعذّر الاتصال بالخادم. تحقق من الاتصال وحاول مجدداً.', null)
  }

  const { status, data } = error.response

  if (status === 401 && tokenStorage.get()) {
    tokenStorage.clear()
    unauthorizedHandler()
  }

  if (status === 403 && data?.reason === 'email_unverified') {
    emailUnverifiedHandler()
  }

  if (status === 422) {
    const fieldErrors = Object.fromEntries(
      Object.entries(data?.errors ?? {}).map(([field, messages]) => [field, messages[0] ?? '']),
    )

    return new ApiError(statusMessages[422], status, fieldErrors, data)
  }

  // A 429 with a reason comes from our own limiters, whose message is Arabic; the framework's default one is English.
  const explainsItself = serverExplainedStatuses.includes(status) || (status === 429 && Boolean(data?.reason))
  const serverMessage = explainsItself ? data?.message : undefined
  const message = serverMessage || statusMessages[status] || 'حدث خطأ في الخادم. يرجى المحاولة لاحقاً.'

  return new ApiError(message, status, {}, data)
}
