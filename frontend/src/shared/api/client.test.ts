import type { AxiosAdapter, AxiosResponse, InternalAxiosRequestConfig } from 'axios'
import { AxiosError } from 'axios'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { ApiError } from './ApiError'
import { api, onEmailUnverified, onUnauthorized } from './client'
import { tokenStorage } from './tokenStorage'

const defaultAdapter = api.defaults.adapter

function respondWith(status: number, data: unknown): AxiosAdapter {
  return async (config: InternalAxiosRequestConfig) => {
    const response = { status, data, statusText: '', headers: {}, config } as AxiosResponse

    if (status >= 400) {
      throw new AxiosError('failed', String(status), config, null, response)
    }

    return response
  }
}

afterEach(() => {
  api.defaults.adapter = defaultAdapter
  onUnauthorized(() => {})
  onEmailUnverified(() => {})
})

describe('api client', () => {
  it('sends the stored bearer token', async () => {
    tokenStorage.set('abc123')
    let sentAuthorization: unknown
    api.defaults.adapter = async (config) => {
      sentAuthorization = config.headers.Authorization
      return respondWith(200, {})(config)
    }

    await api.get('/auth/me')

    expect(sentAuthorization).toBe('Bearer abc123')
  })

  it('turns validation errors into one message per field', async () => {
    api.defaults.adapter = respondWith(422, {
      message: 'The email field is required.',
      errors: { email: ['حقل البريد الإلكتروني مطلوب.', 'second'], 'trip_types.0.trip_type': ['قيمة غير صالحة.'] },
    })

    const error = await api.post('/auth/register').catch((caught: unknown) => caught)

    expect(error).toBeInstanceOf(ApiError)
    expect((error as ApiError).status).toBe(422)
    expect((error as ApiError).fieldErrors).toEqual({
      email: 'حقل البريد الإلكتروني مطلوب.',
      'trip_types.0.trip_type': 'قيمة غير صالحة.',
    })
  })

  it('keeps the server message and body for other errors', async () => {
    api.defaults.adapter = respondWith(403, { message: 'حساب المزود قيد المراجعة.', account_status: 'pending' })

    const error = (await api.get('/provider').catch((caught: unknown) => caught)) as ApiError

    expect(error.message).toBe('حساب المزود قيد المراجعة.')
    expect(error.data).toMatchObject({ account_status: 'pending' })
  })

  it('uses Arabic messages instead of the framework English ones', async () => {
    api.defaults.adapter = respondWith(404, { message: 'Not Found' })
    const notFound = (await api.get('/places/99').catch((caught: unknown) => caught)) as ApiError

    api.defaults.adapter = respondWith(500, { message: 'Server Error' })
    const serverError = (await api.get('/places').catch((caught: unknown) => caught)) as ApiError

    expect(notFound.message).toBe('العنصر المطلوب غير موجود.')
    expect(serverError.message).toBe('حدث خطأ في الخادم. يرجى المحاولة لاحقاً.')
  })

  it('clears the token and notifies on 401', async () => {
    tokenStorage.set('expired')
    const handler = vi.fn()
    onUnauthorized(handler)
    api.defaults.adapter = respondWith(401, { message: 'Unauthenticated.' })

    await api.get('/auth/me').catch(() => {})

    expect(tokenStorage.get()).toBeNull()
    expect(handler).toHaveBeenCalledOnce()
  })

  it('reports an unverified email and keeps the server message', async () => {
    const handler = vi.fn()
    onEmailUnverified(handler)
    api.defaults.adapter = respondWith(403, { message: 'يرجى تأكيد بريدك الإلكتروني أولاً.', reason: 'email_unverified' })

    const error = (await api.get('/plans').catch((caught: unknown) => caught)) as ApiError

    expect(handler).toHaveBeenCalledOnce()
    expect(error.status).toBe(403)
    expect(error.message).toBe('يرجى تأكيد بريدك الإلكتروني أولاً.')
  })

  it('does not report an unverified email for other 403 answers', async () => {
    const handler = vi.fn()
    onEmailUnverified(handler)
    api.defaults.adapter = respondWith(403, { message: 'حساب المزود قيد المراجعة.', account_status: 'pending' })

    await api.get('/provider/services').catch(() => {})

    expect(handler).not.toHaveBeenCalled()
  })

  it('gives an Arabic message when the server cannot be reached', async () => {
    api.defaults.adapter = async (config) => {
      throw new AxiosError('Network Error', 'ERR_NETWORK', config)
    }

    const error = (await api.get('/categories').catch((caught: unknown) => caught)) as ApiError

    expect(error.status).toBeNull()
    expect(error.message).toContain('تعذّر الاتصال بالخادم')
  })

  it('keeps the Arabic message of our own rate limits and hides the framework one', async () => {
    api.defaults.adapter = respondWith(429, { message: 'محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.', reason: 'too_many_attempts' })
    const ours = (await api.post('/auth/register').catch((caught: unknown) => caught)) as ApiError

    api.defaults.adapter = respondWith(429, { message: 'Too Many Attempts.' })
    const framework = (await api.post('/auth/login').catch((caught: unknown) => caught)) as ApiError

    expect(ours.message).toBe('محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.')
    expect(framework.message).toBe('طلبات كثيرة. يرجى المحاولة بعد قليل.')
  })
})
