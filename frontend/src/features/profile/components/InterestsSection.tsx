import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, QueryState, SelectField, Stack } from '../../../shared/ui'
import { answersToValues } from '../schemas'
import { useInterestAnswers, useInterestsForm } from '../hooks/useTouristProfile'
import type { InterestAnswer } from '../types'

const choices = [
  { value: 'yes', label: 'نعم' },
  { value: 'no', label: 'لا' },
]

function InterestsForm({ interests }: { interests: InterestAnswer[] }) {
  const { form, submit, isPending, isSaved } = useInterestsForm(answersToValues(interests))

  return (
    <form onSubmit={submit} noValidate aria-label="اهتماماتي">
      <Stack>
        <FormRootError errors={form.formState.errors} />
        {isSaved && <Alert tone="success">تم حفظ اهتماماتك.</Alert>}
        {interests.map((interest) => (
          <SelectField
            key={interest.id}
            label={interest.question_text}
            hint={interest.short_name}
            options={choices}
            placeholder="بدون إجابة"
            {...form.register(`answers.${interest.id}`)}
          />
        ))}
        <div>
          <Button type="submit" loading={isPending}>
            حفظ الاهتمامات
          </Button>
        </div>
      </Stack>
    </form>
  )
}

export function InterestsSection() {
  const query = useInterestAnswers()

  return (
    <Stack>
      <h2>اهتماماتي</h2>
      <p>أجب بنعم أو لا عمّا يهمك؛ والأسئلة التي تتركها دون إجابة لا تُحفظ.</p>
      <QueryState isPending={query.isPending} error={query.error} isEmpty={query.data?.length === 0} emptyMessage="لا توجد أسئلة اهتمامات حالياً.">
        {query.data && <InterestsForm interests={query.data} />}
      </QueryState>
    </Stack>
  )
}
