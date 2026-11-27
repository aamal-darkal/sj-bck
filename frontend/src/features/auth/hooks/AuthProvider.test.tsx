import { QueryClientProvider } from '@tanstack/react-query'
import { act, render, screen } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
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

  it('becomes a guest when the stored token is rejected', async () => {
    tokenStorage.set('expired-token')
    mockApi([{ url: '/auth/me', status: 401, body: { message: 'Unauthenticated.' } }])

    renderProvider()

    expect(await screen.findByText('guest')).toBeInTheDocument()
    expect(tokenStorage.get()).toBeNull()
  })

  it('starts a session with a new token and user', async () => {
    renderProvider()

    await act(async () => screen.getByText('start').click())

    expect(screen.getByText('خالد')).toBeInTheDocument()
    expect(tokenStorage.get()).toBe('new-token')
  })
})
