import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { useEffect } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { useNavigate } from 'react-router'
import { applyServerErrors } from '../../../shared/forms/applyServerErrors'
import { useAuth } from '../../auth/hooks/AuthContext'
import { useCategories } from '../../catalog/hooks/useCatalog'
import { providerApi } from '../api/providerApi'
import { registerProviderSchema, type RegisterProviderValues } from '../schemas'

/** Provider sign-up: sub-category choices follow the chosen main category. */
export function useProviderRegisterForm() {
  const { startSession } = useAuth()
  const navigate = useNavigate()
  const categories = useCategories()
  const form = useForm<RegisterProviderValues>({
    resolver: zodResolver(registerProviderSchema),
    defaultValues: {
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      business_name: '',
      description: '',
      main_category_id: '',
      sub_category_ids: [],
    },
  })

  const mainCategoryId = useWatch({ control: form.control, name: 'main_category_id' })
  const selectedCategory = categories.data?.find((category) => String(category.id) === mainCategoryId)

  useEffect(() => {
    form.setValue('sub_category_ids', [])
  }, [mainCategoryId, form])

  const mutation = useMutation({
    mutationFn: (values: RegisterProviderValues) =>
      providerApi.register({
        ...values,
        main_category_id: Number(values.main_category_id),
        sub_category_ids: values.sub_category_ids.map(Number),
      }),
    onSuccess: ({ token, data: user }) => {
      startSession(token, user)
      navigate('/provider/status', { replace: true })
    },
    onError: (error) => applyServerErrors(error, form.setError),
  })

  const subCategoryErrors = form.formState.errors.sub_category_ids
  const subCategoryError =
    subCategoryErrors?.message ?? (Array.isArray(subCategoryErrors) ? subCategoryErrors.find(Boolean)?.message : undefined)

  return {
    form,
    categories,
    subCategories: selectedCategory?.sub_categories ?? [],
    subCategoryError,
    submit: form.handleSubmit((values) => mutation.mutate(values)),
    isPending: mutation.isPending,
  }
}
