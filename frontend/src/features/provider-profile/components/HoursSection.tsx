import { FormRootError } from '../../../shared/forms/FormRootError'
import { WeeklyHoursFields } from '../../../shared/hours/WeeklyHoursFields'
import { Alert, Button, Stack } from '../../../shared/ui'
import { useHoursForm } from '../hooks/useProfile'
import type { FullProfile } from '../types'

export function HoursSection({ profile, readOnly }: { profile: FullProfile; readOnly: boolean }) {
  const { form, submit, isPending, isSaved } = useHoursForm(profile)
  const { errors } = form.formState

  return (
    <form onSubmit={submit} noValidate>
      <fieldset disabled={readOnly}>
        <Stack>
          <h2>ساعات العمل</h2>
          <FormRootError errors={errors} />
          {isSaved && <Alert tone="success">تم حفظ ساعات العمل.</Alert>}
          <WeeklyHoursFields control={form.control} register={form.register} errors={errors} readOnly={readOnly} />
          {!readOnly && (
            <Button type="submit" loading={isPending}>
              حفظ ساعات العمل
            </Button>
          )}
        </Stack>
      </fieldset>
    </form>
  )
}
