import { act, renderHook } from '@testing-library/react'
import { useForm } from 'react-hook-form'
import { describe, expect, it } from 'vitest'
import { ApiError } from '../api/ApiError'
import { applyServerErrors } from './applyServerErrors'

type Form = { email: string; trip_types: { trip_type: string }[] }

function useSubscribedForm() {
  const form = useForm<Form>()
  void form.formState.errors
  return form
}

describe('applyServerErrors', () => {
  it('maps field errors onto form fields, including nested paths', () => {
    const { result } = renderHook(useSubscribedForm)
    const error = new ApiError('يرجى تصحيح الحقول المظللة.', 422, {
      email: 'البريد مستخدم مسبقاً.',
      'trip_types.0.trip_type': 'قيمة غير صالحة.',
    })

    act(() => applyServerErrors(error, result.current.setError))

    expect(result.current.formState.errors.email?.message).toBe('البريد مستخدم مسبقاً.')
    expect(result.current.formState.errors.trip_types?.[0]?.trip_type?.message).toBe('قيمة غير صالحة.')
  })

  it('puts other errors in the root error', () => {
    const { result } = renderHook(useSubscribedForm)

    act(() => applyServerErrors(new ApiError('لا يمكن حذف التصنيف.', 409), result.current.setError))

    expect(result.current.formState.errors.root?.server?.message).toBe('لا يمكن حذف التصنيف.')
  })
})
