import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import type { AxiosResponse, InternalAxiosRequestConfig } from 'axios'
import { AxiosError } from 'axios'
import { createMemoryRouter, RouterProvider, type RouteObject } from 'react-router'
import { vi } from 'vitest'
import { AuthContext, type AuthContextValue } from '../features/auth/hooks/AuthContext'
import type { User } from '../features/auth/types'
import { api } from '../shared/api/client'

export function makeUser(overrides: Partial<User> = {}): User {
  return {
    id: 1,
    name: 'سارة أحمد',
    email: 'sara@example.com',
    role: 'tourist',
    is_main_admin: false,
    status: 'active',
    email_verified: true,
    provider: null,
    ...overrides,
  }
}

export function makeAuth(overrides: Partial<AuthContextValue> = {}): AuthContextValue {
  return { user: null, isLoading: false, startSession: vi.fn(), endSession: vi.fn(), ...overrides }
}

export function createTestQueryClient(): QueryClient {
  return new QueryClient({ defaultOptions: { queries: { retry: false }, mutations: { retry: false } } })
}

type RenderRoutesOptions = {
  path?: string
  auth?: AuthContextValue
  queryClient?: QueryClient
}

/** Renders routes in a memory router with a query client and a fixed auth state. */
export function renderRoutes(routes: RouteObject[], { path = '/', auth = makeAuth(), queryClient = createTestQueryClient() }: RenderRoutesOptions = {}) {
  const router = createMemoryRouter(routes, { initialEntries: [path] })

  const result = render(
    <QueryClientProvider client={queryClient}>
      <AuthContext value={auth}>
        <RouterProvider router={router} />
      </AuthContext>
    </QueryClientProvider>,
  )

  return { ...result, router, queryClient }
}

/** Accepts the open confirmation dialog. */
export async function acceptConfirm() {
  await userEvent.click(screen.getByRole('button', { name: 'تأكيد' }))
}

type MockRoute = {
  method?: string
  url: string
  status?: number
  body?: unknown
}

/** Replaces the API transport with canned responses; returns the list of requests that were sent. */
export function mockApi(routes: MockRoute[]) {
  const requests: { method: string; url: string; data: unknown; params: unknown }[] = []

  api.defaults.adapter = async (config: InternalAxiosRequestConfig) => {
    const method = (config.method ?? 'get').toUpperCase()
    const url = config.url ?? ''
    const data = config.data instanceof FormData || !config.data ? config.data : JSON.parse(config.data as string)
    requests.push({ method, url, data, params: config.params })

    const route = routes.find((candidate) => (candidate.method ?? 'GET') === method && candidate.url === url)
    const status = route?.status ?? (route ? 200 : 404)
    const response = { status, data: route?.body ?? {}, statusText: '', headers: {}, config } as AxiosResponse

    if (status >= 400) {
      throw new AxiosError('failed', String(status), config, null, response)
    }

    return response
  }

  return requests
}
