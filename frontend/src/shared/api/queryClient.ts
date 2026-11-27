import { QueryClient } from '@tanstack/react-query'
import { isApiError } from './ApiError'

/** Retries only network and server failures, never client errors such as 403 or 422. */
export function createQueryClient(): QueryClient {
  return new QueryClient({
    defaultOptions: {
      queries: {
        retry: (failureCount, error) =>
          failureCount < 2 && !(isApiError(error) && error.status !== null && error.status < 500),
        refetchOnWindowFocus: false,
      },
    },
  })
}
