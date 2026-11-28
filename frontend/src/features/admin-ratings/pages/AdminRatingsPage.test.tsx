import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { RouteObject } from 'react-router'
import { describe, expect, it } from 'vitest'
import { makeAuth, makeUser, mockApi, renderRoutes } from '../../../test/render'
import type { AdminRating } from '../types'
import { AdminRatingsPage } from './AdminRatingsPage'

const routes: RouteObject[] = [{ path: '/admin/ratings', element: <AdminRatingsPage /> }]

const auth = makeAuth({ user: makeUser({ role: 'admin' }) })

const meta = { current_page: 1, last_page: 1, per_page: 20, total: 2 }

const visible: AdminRating = {
  id: 1,
  stars: 1,
  comment: 'كلام مسيء',
  is_hidden: false,
  hidden_at: null,
  hidden_by_name: null,
  user: { id: 5, name: 'سامي الحلبي' },
  target: { type: 'service', id: 9, name: 'غرفة مزدوجة', provider_name: 'فندق الياسمين' },
  created_at: '2026-11-20T10:00:00Z',
  updated_at: '2026-11-20T10:00:00Z',
}

const hidden: AdminRating = { ...visible, id: 2, comment: 'تعليق مخفي', is_hidden: true, target: { type: 'place', id: 3, name: 'قلعة دمشق' } }

describe('admin rating moderation', () => {
  it('hides a visible comment and restores a hidden one', async () => {
    const requests = mockApi([
      { url: '/admin/ratings', body: { data: [visible, hidden], meta } },
      { method: 'PATCH', url: '/admin/ratings/1/hide', body: { data: { ...visible, is_hidden: true } } },
      { method: 'PATCH', url: '/admin/ratings/2/restore', body: { data: { ...hidden, is_hidden: false } } },
    ])
    renderRoutes(routes, { path: '/admin/ratings', auth })

    const visibleRow = (await screen.findByText('كلام مسيء')).closest('tr')!
    expect(within(visibleRow).getByText('خدمة: غرفة مزدوجة — فندق الياسمين')).toBeInTheDocument()
    await userEvent.click(within(visibleRow).getByRole('button', { name: 'إخفاء التعليق' }))

    const hiddenRow = screen.getByText('تعليق مخفي').closest('tr')!
    expect(within(hiddenRow).getByText('مخفي')).toBeInTheDocument()
    await userEvent.click(within(hiddenRow).getByRole('button', { name: 'إظهار التعليق' }))

    await waitFor(() => {
      const patched = requests.filter((request) => request.method === 'PATCH').map((request) => request.url)
      expect(patched).toEqual(['/admin/ratings/1/hide', '/admin/ratings/2/restore'])
    })
  })

  it('filters by hidden or visible comments', async () => {
    const requests = mockApi([{ url: '/admin/ratings', body: { data: [hidden], meta } }])
    renderRoutes(routes, { path: '/admin/ratings', auth })

    await screen.findByText('تعليق مخفي')
    await userEvent.selectOptions(screen.getByLabelText('الحالة'), 'المخفية')

    await waitFor(() => expect(requests.some((request) => (request.params as { hidden?: string }).hidden === '1')).toBe(true))
  })

  it('shows why an admin cannot moderate their own rating', async () => {
    mockApi([
      { url: '/admin/ratings', body: { data: [visible], meta } },
      {
        method: 'PATCH',
        url: '/admin/ratings/1/hide',
        status: 403,
        body: { message: 'لا يمكنك مراجعة تعليق على تقييم كتبته بنفسك؛ يراجعه مدير آخر.' },
      },
    ])
    renderRoutes(routes, { path: '/admin/ratings', auth })

    const row = (await screen.findByText('كلام مسيء')).closest('tr')!
    await userEvent.click(within(row).getByRole('button', { name: 'إخفاء التعليق' }))

    expect(await screen.findByRole('alert')).toHaveTextContent('لا يمكنك مراجعة تعليق على تقييم كتبته بنفسك؛ يراجعه مدير آخر.')
  })
})
