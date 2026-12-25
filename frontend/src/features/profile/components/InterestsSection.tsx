import { Controller } from 'react-hook-form'
import { FormRootError } from '../../../shared/forms/FormRootError'
import { Alert, Button, ChoiceField, InfoHeading, QueryState, Stack } from '../../../shared/ui'
import { answerOptions, answersToValues } from '../schemas'
import { useInterestAnswers, useInterestsForm } from '../hooks/useTouristProfile'
import type { InterestAnswer } from '../types'

function InterestsForm({ interests }: { interests: InterestAnswer[] }) {
  const { form, submit, isPending, isSaved } = useInterestsForm(answersToValues(interests))

  return (
    <form onSubmit={submit} noValidate aria-label="اهتماماتي">
      <Stack>
        <FormRootError errors={form.formState.errors} />
        {isSaved && <Alert tone="success">تم حفظ اهتماماتك.</Alert>}
        <div>
          {interests.map((interest) => (
            <Controller
              key={interest.id}
              control={form.control}
              name={`answers.${interest.id}`}
              render={({ field }) => <ChoiceField label={interest.question_text} options={answerOptions} value={field.value} onChange={field.onChange} />}
            />
          ))}
        </div>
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
    <Stack gap={3}>
      <InfoHeading info="أجب بنعم أو لا عمّا يهمك؛ والأسئلة التي تتركها دون إجابة لا تُحفظ.">
        <h2>اهتماماتي</h2>
      </InfoHeading>
      <QueryState isPending={query.isPending} error={query.error} isEmpty={query.data?.length === 0} emptyMessage="لا توجد أسئلة اهتمامات حالياً.">
        {query.data && <InterestsForm interests={query.data} />}
      </QueryState>
    </Stack>
  )
}
