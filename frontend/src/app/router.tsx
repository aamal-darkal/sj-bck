import { createBrowserRouter, type RouteObject } from 'react-router'
import { EmailVerifiedPage } from '../features/auth/pages/EmailVerifiedPage'
import { ForgotPasswordPage } from '../features/auth/pages/ForgotPasswordPage'
import { LoginPage } from '../features/auth/pages/LoginPage'
import { RegisterPage } from '../features/auth/pages/RegisterPage'
import { ResetPasswordPage } from '../features/auth/pages/ResetPasswordPage'
import { AppLayout } from './layout/AppLayout'
import { HomePage, NotFoundPage, ProviderHomePage } from './pages/placeholders'
import { RequireApprovedProvider, RequireAuth, RequireGuest } from './routing/guards'

export const routes: RouteObject[] = [
  {
    element: <AppLayout />,
    children: [
      { index: true, element: <HomePage /> },
      { path: 'email-verified', element: <EmailVerifiedPage /> },
      {
        element: <RequireGuest />,
        children: [
          { path: 'login', element: <LoginPage /> },
          { path: 'register', element: <RegisterPage /> },
          { path: 'forgot-password', element: <ForgotPasswordPage /> },
          { path: 'reset-password', element: <ResetPasswordPage /> },
        ],
      },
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
