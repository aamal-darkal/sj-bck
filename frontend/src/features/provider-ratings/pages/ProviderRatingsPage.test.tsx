import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { PublicRating } from '../../ratings/types'
import type { ServiceRatingSummary } from '../types'
import { ProviderRatingsPage } from './ProviderRatingsPage'

const routes: RouteObject[] = [{ path: '/provider/ratings', element: <ProviderRatingsPage /> }]

const auth = makeAuth({ user: makeUser({ role: 'provider' }) })

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 2 }

const distribution = (counts: number[]) => counts.map((count, index) => ({ stars: index + 1, count }))

const summary: ServiceRatingSummary[] = [
  { service_id: 9, service_name: 'غرفة مزدوجة', avg_rating: '4.00', ratings_count: 3, stars_distribution: distribution([0, 1, 0, 0, 2]) },
  { service_id: 10, service_name: 'جناح', avg_rating: null, ratings_count: 0, stars_distribution: distribution([0, 0, 0, 0, 0]) },
]

const ratings: PublicRating[] = [
  { id: 1, stars: 5, comment: 'ممتازة', comment_hidden: false, author_first_name: 'عبد الله', service: { id: 9, name: 'غرفة مزدوجة' }, created_at: '2026-11-20T10:00:00Z', updated_at: '2026-11-20T10:00:00Z' },
  { id: 2, stars: 2, comment: null, comment_hidden: true, author_first_name: 'ليلى', service: { id: 9, name: 'غرفة مزدوجة' }, created_at: '2026-11-21T10:00:00Z', updated_at: '2026-11-21T10:00:00Z' },
]

describe('provider ratings', () => {
  it('shows the summary per service and the ratings', async () => {
    mockApi([
      { url: '/provider/ratings/summary', body: { data: summary } },
      { url: '/provider/ratings', body: { data: ratings, meta } },
    ])
    renderRoutes(routes, { path: '/provider/ratings', auth })

    const roomRow = (await screen.findByRole('cell', { name: '4.0 من 5' })).closest('tr')!
    const headers = screen.getAllByRole('columnheader').slice(0, 8).map((cell) => cell.textContent)
    expect(headers).toEqual(['الخدمة', 'المتوسط', 'عدد التقييمات', '5 ★', '4 ★', '3 ★', '2 ★', '1 ★'])
    expect(within(roomRow).getAllByRole('cell').slice(2).map((cell) => cell.textContent)).toEqual(['3', '2', '0', '0', '1', '0'])
    expect(screen.getByRole('cell', { name: 'لا توجد تقييمات' })).toBeInTheDocument()

    expect(await screen.findByText('ممتازة')).toBeInTheDocument()
    expect(screen.getByText('أخفى المدير هذا التعليق.')).toBeInTheDocument()
    expect(screen.getByText('عبد الله')).toBeInTheDocument()
  })

  it('filters the ratings by service', async () => {
    const requests = mockApi([
      { url: '/provider/ratings/summary', body: { data: summary } },
      { url: '/provider/ratings', body: { data: ratings, meta } },
    ])
    renderRoutes(routes, { path: '/provider/ratings', auth })

    await userEvent.selectOptions(screen.getByLabelText('الخدمة'), await screen.findByRole('option', { name: 'جناح' }))

    await waitFor(() =>
      expect(requests.some((request) => request.url === '/provider/ratings' && (request.params as { service_id?: number }).service_id === 10)).toBe(true),
    )
  })
})
