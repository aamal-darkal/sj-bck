import { useFieldArray } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, CheckboxField, InfoHeading, SelectField, Stack, TextField } from '../../../shared/ui'
import { useContactsForm } from '../hooks/useProfile'
import { emptyContact } from '../schemas'
import { contactTypeLabels, contactTypes, type FullProfile } from '../types'

const maxContacts = 10

export function ContactsSection({ profile, readOnly }: { profile: FullProfile; readOnly: boolean }) {
  const { form, submit, isPending, isSaved } = useContactsForm(profile)
  const { fields, append, remove } = useFieldArray({ control: form.control, name: 'contacts' })
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <fieldset disabled={readOnly}>
        <Stack>
          <InfoHeading info="الوسائل العامة تظهر للسياح؛ غير العامة يراها مدير النظام فقط.">
            <h2>وسائل التواصل</h2>
          </InfoHeading>
          <FormRootError errors={errors} />
          {errors.contacts?.message && <Alert tone="danger">{errors.contacts.message}</Alert>}
          {isSaved && <Alert tone="success">تم حفظ وسائل التواصل.</Alert>}
          {fields.length === 0 && <Alert>لا توجد وسائل تواصل بعد.</Alert>}
          {fields.map((field, index) => (
            <fieldset key={field.id} aria-label={`وسيلة التواصل ${index + 1}`}>
              <Stack direction="row" gap={3} align="end">
                <SelectField
                  label="النوع"
                  options={contactTypes.map((type) => ({ value: type, label: contactTypeLabels[type] }))}
                  error={errors.contacts?.[index]?.type?.message}
                  {...form.register(`contacts.${index}.type`)}
                />
                <TextField label="القيمة" dir="ltr" error={errors.contacts?.[index]?.value?.message} {...form.register(`contacts.${index}.value`)} />
                <CheckboxField label="أساسية" error={errors.contacts?.[index]?.is_primary?.message} {...form.register(`contacts.${index}.is_primary`)} />
                <CheckboxField label="عامة" {...form.register(`contacts.${index}.is_public`)} />
                {!readOnly && (
                  <Button variant="danger" onClick={() => remove(index)}>
                    إزالة
                  </Button>
                )}
              </Stack>
            </fieldset>
          ))}
          {!readOnly && (
            <Stack direction="row" gap={2}>
              <Button variant="secondary" disabled={fields.length >= maxContacts} onClick={() => append(emptyContact)}>
                إضافة وسيلة
              </Button>
              <Button type="submit" loading={isPending}>
                حفظ وسائل التواصل
              </Button>
            </Stack>
          )}
        </Stack>
      </fieldset>
    </form>
  )
}
