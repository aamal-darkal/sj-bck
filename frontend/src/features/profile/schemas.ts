import { z } from 'zod'
import type { InterestAnswerInput } from './api/profileApi'
import type { InterestAnswer } from './types'

export const phonePattern = /^\+?[0-9][0-9 -]{6,19}$/

export const phoneSchema = z.object({
  value: z
    .string()
    .trim()
    .refine((value) => value === '' || phonePattern.test(value), 'أدخل رقم هاتف صحيحاً، مثل +963 11 123 4567.'),
})

export type PhoneValues = z.infer<typeof phoneSchema>

export const answerChoices = ['', 'yes', 'no'] as const

export type AnswerChoice = (typeof answerChoices)[number]

export const answerOptions: { value: AnswerChoice; label: string }[] = [
  { value: 'yes', label: 'نعم' },
  { value: 'no', label: 'لا' },
  { value: '', label: 'بدون إجابة' },
]

export const interestsSchema = z.object({
  answers: z.record(z.string(), z.enum(answerChoices)),
})

export type InterestsValues = z.infer<typeof interestsSchema>

export function answersToValues(interests: InterestAnswer[]): InterestsValues {
  return {
    answers: Object.fromEntries(interests.map((interest) => [String(interest.id), interest.answer === null ? '' : interest.answer ? 'yes' : 'no'])),
  }
}

/** Unanswered questions are left out, so the server stores no row for them. */
export function valuesToAnswers(values: InterestsValues): InterestAnswerInput[] {
  return Object.entries(values.answers)
    .filter(([, choice]) => choice !== '')
    .map(([id, choice]) => ({ interest_id: Number(id), answer: choice === 'yes' }))
}

export function hasAnswers(interests: InterestAnswer[]): boolean {
  return interests.some((interest) => interest.answer !== null)
}
