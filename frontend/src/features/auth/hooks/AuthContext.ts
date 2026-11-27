import { createContext, useContext } from 'react'
import type { User } from '../types'

export type AuthContextValue = {
  user: User | null
  isLoading: boolean
  startSession: (token: string, user: User) => void
  endSession: () => void
}

export const AuthContext = createContext<AuthContextValue | null>(null)

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth must be used inside AuthProvider')
  }

  return context
}
