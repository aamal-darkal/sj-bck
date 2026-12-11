import { SelectField, Stack } from '../../../shared/ui'
import type { InterestDraft } from '../hooks/useTouristProfile'
import { answerOptions, type AnswerChoice } from '../schemas'

/** The interest questions inside another form; they are saved to the profile when that form is. */
export function PlanInterests({ draft }: { draft: InterestDraft }) {
  if (!draft.interests.length) {
    return null
  }

  return (
    <details>
      <summary>اهتماماتي (اختياري)</summary>
      <Stack gap={3}>
        <p>تُحفظ إجاباتك في ملفك عند إنشاء الخطة.</p>
        {draft.interests.map((interest) => (
          <SelectField
            key={interest.id}
            label={interest.question_text}
            hint={interest.short_name}
            options={answerOptions}
            placeholder="بدون إجابة"
            value={draft.values[String(interest.id)] ?? ''}
            onChange={(event) => draft.change(interest.id, event.target.value as AnswerChoice)}
          />
        ))}
      </Stack>
    </details>
  )
}
