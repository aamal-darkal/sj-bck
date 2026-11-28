import { QueryClientProvider } from '@tanstack/react-query'
import { act, render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { api } from '../../../shared/api/client'
import { tokenStorage } from '../../../shared/api/tokenStorage'
import { createTestQueryClient, makeUser, mockApi } from '../../../test/render'
import { useAuth } from './AuthContext'
import { AuthProvider } from './AuthProvider'

function CurrentUser() {
  const { user, isLoading, startSession } = useAuth()

  if (isLoading) {
    return <p>loading</p>
  }

  return (
    <>
      <p>{user ? user.name : 'guest'}</p>
      {user && <p>{`${user.name} (${user.email_verified ? 'مؤكد' : 'غير مؤكد'})`}</p>}
      {user?.is_main_admin && <p>المدير الرئيسي</p>}
      <button onClick={() => startSession('new-token', makeUser({ name: 'خالد' }))}>start</button>
    </>
  )
}

function renderProvider() {
  return render(
    <QueryClientProvider client={createTestQueryClient()}>
      <AuthProvider>
        <CurrentUser />
      </AuthProvider>
    </QueryClientProvider>,
  )
}

describe('AuthProvider', () => {
  it('is a guest without a stored token', () => {
    renderProvider()

    expect(screen.getByText('guest')).toBeInTheDocument()
  })

  it('loads the current user for a stored token', async () => {
    tokenStorage.set('stored-token')
    mockApi([{ url: '/auth/me', body: { data: makeUser({ name: 'سارة أحمد' }) } }])

    renderProvider()

    expect(await screen.findByText('سارة أحمد')).toBeInTheDocument()
  })

  it('keeps whether the current user is the main admin', async () => {
    tokenStorage.set('stored-token')
    mockApi([{ url: '/auth/me', body: { data: makeUser({ name: 'مدير النظام', role: 'admin', is_main_admin: true }) } }])

    renderProvider()

    expect(await screen.findByText('المدير الرئيسي')).toBeInTheDocument()
  })

  it('becomes a guest when the stored token is rejected', async () => {
    tokenStorage.set('expired-token')
    mockApi([{ url: '/auth/me', status: 401, body: { message: 'Unauthenticated.' } }])

    renderProvider()

    expect(await screen.findByText('guest')).toBeInTheDocument()
    expect(tokenStorage.get()).toBeNull()
  })

  it('marks the user unverified from a 403 without asking for the user again', async () => {
    tokenStorage.set('stored-token')
    const requests = mockApi([
      { url: '/auth/me', body: { data: makeUser({ name: 'سارة أحمد', email_verified: true }) } },
      { url: '/plans', status: 403, body: { message: 'يرجى تأكيد بريدك الإلكتروني أولاً.', reason: 'email_unverified' } },
    ])
    renderProvider()
    expect(await screen.findByText('سارة أحمد (مؤكد)')).toBeInTheDocument()

    await act(async () => {
      await api.get('/plans').catch(() => {})
      await api.get('/plans').catch(() => {})
    })

    expect(await screen.findByText('سارة أحمد (غير مؤكد)')).toBeInTheDocument()
    expect(requests.filter((request) => request.url === '/auth/me')).toHaveLength(1)
  })

  it('starts a session with a new token and user', async () => {
    renderProvider()

    await act(async () => screen.getByText('start').click())

    expect(screen.getByText('خالد')).toBeInTheDocument()
    expect(tokenStorage.get()).toBe('new-token')
  })
})
