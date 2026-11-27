import { createBrowserRouter, type RouteObject } from 'react-router'
import { AppLayout } from './layout/AppLayout'
import { HomePage, NotFoundPage, ProviderHomePage } from './pages/placeholders'
import { RequireApprovedProvider, RequireAuth } from './routing/guards'

export const routes: RouteObject[] = [
  {
    element: <AppLayout />,
    children: [
      { index: true, element: <HomePage /> },
      {
        element: <RequireAuth roles={['provider']} />,
        children: [
          {
            element: <RequireApprovedProvider />,
            children: [{ path: 'provider', element: <ProviderHomePage /> }],
          },
        ],
      },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]

export function createAppRouter() {
  return createBrowserRouter(routes)
}
