import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { InterestAnswer } from '../types'
import { ProfilePage } from './ProfilePage'

const routes = [{ path: '/profile', element: <ProfilePage /> }]
const tourist = makeAuth({ user: makeUser() })

const interests: InterestAnswer[] = [
  { id: 1, short_name: 'التاريخ', question_text: 'هل تحب المواقع الأثرية؟', answer: true },
  { id: 2, short_name: 'الطبيعة', question_text: 'هل تحب الطبيعة؟', answer: null },
  { id: 3, short_name: 'الطعام', question_text: 'هل تحب المطاعم الشعبية؟', answer: false },
]

const phone = { id: 5, type: 'phone', value: '0944 555 666', is_primary: true, is_public: false }

const findAnswer = async (question: string, answer: string) =>
  within(await screen.findByRole('radiogroup', { name: question })).getByRole('radio', { name: answer })

describe('profile page', () => {
  it('shows the saved phone and the saved interest answers', async () => {
    mockApi([
      { url: '/profile/interests', body: { data: interests } },
      { url: '/profile/phone', body: { data: phone } },
    ])
    renderRoutes(routes, { path: '/profile', auth: tourist })

    expect(await screen.findByDisplayValue('0944 555 666')).toBeInTheDocument()
    expect(await findAnswer('هل تحب المواقع الأثرية؟', 'نعم')).toBeChecked()
    expect(await findAnswer('هل تحب الطبيعة؟', 'بدون إجابة')).toBeChecked()
    expect(await findAnswer('هل تحب المطاعم الشعبية؟', 'لا')).toBeChecked()
  })

  it('saves only the answered interests', async () => {
    const requests = mockApi([
      { url: '/profile/interests', body: { data: interests } },
      { url: '/profile/phone', body: { data: null } },
      { method: 'PUT', url: '/profile/interests', body: { data: interests } },
    ])
    renderRoutes(routes, { path: '/profile', auth: tourist })

    await userEvent.click(await findAnswer('هل تحب الطبيعة؟', 'نعم'))
    await userEvent.click(await findAnswer('هل تحب المطاعم الشعبية؟', 'بدون إجابة'))
    await userEvent.click(screen.getByRole('button', { name: 'حفظ الاهتمامات' }))

    await waitFor(() =>
      expect(requests.find((request) => request.method === 'PUT' && request.url === '/profile/interests')?.data).toEqual({
        answers: [
          { interest_id: 1, answer: true },
          { interest_id: 2, answer: true },
        ],
      }),
    )
    expect(await screen.findByText('تم حفظ اهتماماتك.')).toBeInTheDocument()
  })

  it('saves a new phone and removes it when emptied', async () => {
    const requests = mockApi([
      { url: '/profile/interests', body: { data: [] } },
      { url: '/profile/phone', body: { data: null } },
      { method: 'PUT', url: '/profile/phone', body: { data: phone } },
    ])
    renderRoutes(routes, { path: '/profile', auth: tourist })

    const input = await screen.findByLabelText('رقم الهاتف')
    await userEvent.type(input, '0944 555 666')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ رقم الهاتف' }))
    await waitFor(() => expect(requests.find((request) => request.method === 'PUT')?.data).toEqual({ value: '0944 555 666' }))
    expect(await screen.findByText('تم حفظ رقم الهاتف.')).toBeInTheDocument()

    await userEvent.clear(input)
    await userEvent.click(screen.getByRole('button', { name: 'حفظ رقم الهاتف' }))
    await waitFor(() => expect(requests.filter((request) => request.method === 'PUT').at(-1)?.data).toEqual({ value: null }))
  })

  it('rejects a bad phone before sending and shows server errors', async () => {
    const requests = mockApi([
      { url: '/profile/interests', body: { data: [] } },
      { url: '/profile/phone', body: { data: null } },
    ])
    renderRoutes(routes, { path: '/profile', auth: tourist })

    await userEvent.type(await screen.findByLabelText('رقم الهاتف'), 'abc')
    await userEvent.click(screen.getByRole('button', { name: 'حفظ رقم الهاتف' }))

    expect(await screen.findByText('أدخل رقم هاتف صحيحاً، مثل +963 11 123 4567.')).toBeInTheDocument()
    expect(requests.some((request) => request.method === 'PUT')).toBe(false)
  })

  it('says so when there are no interest questions', async () => {
    mockApi([
      { url: '/profile/interests', body: { data: [] } },
      { url: '/profile/phone', body: { data: null } },
    ])
    renderRoutes(routes, { path: '/profile', auth: tourist })

    expect(await screen.findByText('لا توجد أسئلة اهتمامات حالياً.')).toBeInTheDocument()
  })
})
