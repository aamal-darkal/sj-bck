import { screen, waitFor } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { InterestAnswer } from '../../profile/types'
import { HomePage } from './HomePage'

const routes = [{ path: '/', element: <HomePage /> }]

const unanswered: InterestAnswer[] = [{ id: 1, short_name: 'التاريخ', question_text: 'هل تحب المواقع الأثرية؟', answer: null }]
const answered: InterestAnswer[] = [{ ...unanswered[0], answer: false }]

const places = { url: '/places', body: { data: [1, 2, 3, 4].map((id) => ({ id, name: `مكان ${id}`, avg_rating: '4.50', ratings_count: 2, entry_price: null, estimated_duration_minutes: null, main_image_url: null })), meta: {} } }
const askedForInterests = (requests: { url: string }[]) => requests.some((request) => request.url === '/profile/interests')

const promptLink = 'أجب عن أسئلة الاهتمامات'

describe('home page', () => {
  it('invites a visitor to start and shows the three best rated places without asking for interests', async () => {
    const requests = mockApi([places])
    renderRoutes(routes)

    expect(await screen.findByText('مرحباً بك في رحلة ذكية')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'ابدأ التخطيط لرحلتك' })).toHaveAttribute('href', '/register')
    expect(await screen.findByRole('link', { name: 'مكان 3' })).toHaveAttribute('href', '/places/3')
    expect(screen.queryByRole('link', { name: 'مكان 4' })).not.toBeInTheDocument()
    expect(askedForInterests(requests)).toBe(false)
  })

  it('asks a tourist with no saved answers to fill in the interests', async () => {
    mockApi([{ url: '/profile/interests', body: { data: unanswered } }])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })

    expect(await screen.findByText('مرحباً، سارة أحمد')).toBeInTheDocument()
    expect(await screen.findByRole('link', { name: promptLink })).toHaveAttribute('href', '/profile')
    expect(screen.getByRole('link', { name: 'ابدأ خطة جديدة' })).toHaveAttribute('href', '/plans/new')
  })

  it('does not ask a tourist who already answered, even with a "no"', async () => {
    const requests = mockApi([{ url: '/profile/interests', body: { data: answered } }])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })

    expect(await screen.findByRole('link', { name: 'ابدأ خطة جديدة' })).toBeInTheDocument()
    await waitFor(() => expect(askedForInterests(requests)).toBe(true))
    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(screen.queryByRole('link', { name: promptLink })).not.toBeInTheDocument()
  })

  it('does not ask when there are no interest questions', async () => {
    const requests = mockApi([{ url: '/profile/interests', body: { data: [] } }])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser() }) })

    await screen.findByRole('link', { name: 'ابدأ خطة جديدة' })
    await waitFor(() => expect(askedForInterests(requests)).toBe(true))
    await new Promise((resolve) => setTimeout(resolve, 50))
    expect(screen.queryByRole('link', { name: promptLink })).not.toBeInTheDocument()
  })

  it('does not call the interests endpoint for an unverified tourist', async () => {
    const requests = mockApi([])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser({ email_verified: false }) }) })

    expect(await screen.findByText('مرحباً، سارة أحمد')).toBeInTheDocument()
    expect(askedForInterests(requests)).toBe(false)
  })

  it('sends a provider to the dashboard when approved and to the status page otherwise', async () => {
    const requests = mockApi([])
    const provider = { id: 2, main_category_id: 1, business_name: 'فندق الشام', description: '', account_status: 'approved' as const, review_note: null }
    const { unmount } = renderRoutes(routes, { auth: makeAuth({ user: makeUser({ role: 'provider', provider }) }) })

    expect(await screen.findByRole('link', { name: 'لوحة المزود' })).toHaveAttribute('href', '/provider')
    unmount()

    renderRoutes(routes, { auth: makeAuth({ user: makeUser({ role: 'provider', provider: { ...provider, account_status: 'pending' } }) }) })
    expect(await screen.findByRole('link', { name: 'لوحة المزود' })).toHaveAttribute('href', '/provider/status')
    expect(requests).toHaveLength(0)
    expect(screen.queryByRole('link', { name: promptLink })).not.toBeInTheDocument()
  })

  it('sends an admin to the admin area without asking for interests', async () => {
    const requests = mockApi([])
    renderRoutes(routes, { auth: makeAuth({ user: makeUser({ role: 'admin' }) }) })

    expect(await screen.findByRole('link', { name: 'لوحة الإدارة' })).toHaveAttribute('href', '/admin')
    expect(requests).toHaveLength(0)
    expect(screen.queryByRole('link', { name: promptLink })).not.toBeInTheDocument()
  })
})
