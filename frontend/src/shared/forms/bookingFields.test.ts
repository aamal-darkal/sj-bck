import { describe, expect, it } from 'vitest'
import { answerDefaults, answersToInput, buildAnswersSchema, formatAnswer, type BookingField } from './bookingFields'

const fields: BookingField[] = [
  { key: 'room_type', label: 'نوع الغرفة', type: 'select', required: true, options: ['مفردة', 'مزدوجة'] },
  { key: 'age', label: 'العمر', type: 'number', required: false },
  { key: 'arrival', label: 'الوصول', type: 'date', required: false },
  { key: 'breakfast', label: 'إفطار', type: 'boolean', required: true },
  { key: 'notes', label: 'ملاحظات', type: 'text', required: true },
]

describe('booking answers', () => {
  it('starts empty, with checkboxes unchecked', () => {
    expect(answerDefaults(fields)).toEqual({ room_type: '', age: '', arrival: '', breakfast: false, notes: '' })
  })

  it('needs the required fields and accepts empty optional ones', () => {
    const schema = buildAnswersSchema(fields)

    expect(schema.safeParse(answerDefaults(fields)).success).toBe(false)
    expect(schema.safeParse({ room_type: 'مزدوجة', age: '', arrival: '', breakfast: true, notes: 'x' }).success).toBe(true)
  })

  it('checks each value against its type', () => {
    const schema = buildAnswersSchema(fields)
    const base = { room_type: 'مزدوجة', age: '', arrival: '', breakfast: false, notes: 'x' }

    expect(schema.safeParse({ ...base, room_type: 'جناح' }).success).toBe(false)
    expect(schema.safeParse({ ...base, age: 'abc' }).success).toBe(false)
    expect(schema.safeParse({ ...base, age: '-2.5' }).success).toBe(true)
    expect(schema.safeParse({ ...base, arrival: '01/02/2027' }).success).toBe(false)
    expect(schema.safeParse({ ...base, notes: 'ا'.repeat(501) }).success).toBe(false)
    expect(schema.safeParse({ ...base, notes: '   ' }).success).toBe(false)
  })

  it('sends only the answered fields, trimmed', () => {
    expect(answersToInput(fields, { room_type: 'مزدوجة', age: '', arrival: '', breakfast: false, notes: '  طابق علوي ' })).toEqual({
      room_type: 'مزدوجة',
      breakfast: false,
      notes: 'طابق علوي',
    })
  })

  it('shows a checkbox answer as yes or no', () => {
    expect(formatAnswer({ key: 'a', label: 'a', type: 'boolean', value: true })).toBe('نعم')
    expect(formatAnswer({ key: 'a', label: 'a', type: 'number', value: 7 })).toBe('7')
  })
})
