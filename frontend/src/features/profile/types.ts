export type InterestAnswer = {
  id: number
  short_name: string
  question_text: string
  /** true for yes, false for no, null while unanswered. */
  answer: boolean | null
}

export type SavedPhone = {
  id: number
  type: 'phone'
  value: string
  is_primary: boolean
  is_public: boolean
}
