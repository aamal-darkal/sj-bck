import { ChoiceField, Stack } from '../../../shared/ui'
import type { InterestDraft } from '../hooks/useTouristProfile'
import { answerOptions } from '../schemas'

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
        <div>
          {draft.interests.map((interest) => (
            <ChoiceField
              key={interest.id}
              label={interest.question_text}
              options={answerOptions}
              value={draft.values[String(interest.id)] ?? ''}
              onChange={(choice) => draft.change(interest.id, choice)}
            />
          ))}
        </div>
      </Stack>
    </details>
  )
}
