import { Link } from 'react-router'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, Card, CheckboxField, Page, QueryState, SelectField, Stack, TextAreaField, TextField } from '../../../shared/ui'
import { AccountFields } from '../../auth/components/AccountFields'
import { useProviderRegisterForm } from '../hooks/useProviderRegisterForm'

export function ProviderRegisterPage() {
  const { form, categories, subCategories, subCategoryError, submit, isPending } = useProviderRegisterForm()
  const { errors } = form.formState

  return (
    <Page title="انضم كمزوّد خدمة" subtitle="سنراجع طلبك ونبلغك عبر البريد عند الموافقة." narrow>
      <Card>
        <form onSubmit={submit} noValidate>
          <Stack>
            <Alert>بعد التسجيل يراجع مدير النظام حسابك قبل أن تتمكن من إدارة خدماتك.</Alert>
            <FormRootError errors={errors} />
            <AccountFields register={form.register} errors={errors} />
            <TextField label="اسم المنشأة" error={errors.business_name?.message} {...form.register('business_name')} />
            <TextAreaField label="الوصف" error={errors.description?.message} {...form.register('description')} />
            <QueryState isPending={categories.isPending} error={categories.error}>
              <SelectField
                label="التصنيف الرئيسي"
                placeholder="اختر التصنيف"
                options={(categories.data ?? []).map((category) => ({ value: category.id, label: category.name }))}
                error={errors.main_category_id?.message}
                {...form.register('main_category_id')}
              />
            </QueryState>
            {subCategories.length > 0 && (
              <fieldset>
                <legend>التصنيفات الفرعية (اختياري)</legend>
                <Stack gap={2}>
                  {subCategories.map((subCategory) => (
                    <CheckboxField
                      key={subCategory.id}
                      label={subCategory.name}
                      value={String(subCategory.id)}
                      {...form.register('sub_category_ids')}
                    />
                  ))}
                  {subCategoryError && <Alert tone="danger">{subCategoryError}</Alert>}
                </Stack>
              </fieldset>
            )}
            <Button type="submit" loading={isPending}>
              تسجيل
            </Button>
            <p>
              لديك حساب؟ <Link to="/login">تسجيل الدخول</Link>
            </p>
          </Stack>
        </form>
      </Card>
    </Page>
  )
}
