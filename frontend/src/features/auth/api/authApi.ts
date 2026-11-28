import { api } from '../../../shared/api/client'
import type { Resource } from '../../../shared/api/types'
import type { AuthResponse, User } from '../types'

export type LoginInput = { email: string; password: string }

export type RegisterTouristInput = {
  name: string
  email: string
  password: string
  password_confirmation: string
}

export type ResetPasswordInput = {
  token: string
  email: string
  password: string
  password_confirmation: string
}

export const authApi = {
  async me(): Promise<User> {
    const { data } = await api.get<Resource<User>>('/auth/me')
    return data.data
  },
  async login(input: LoginInput): Promise<AuthResponse> {
    const { data } = await api.post<AuthResponse>('/auth/login', { ...input, device_name: 'web' })
    return data
  },
  async logout(): Promise<void> {
    await api.post('/auth/logout')
  },
  async registerTourist(input: RegisterTouristInput): Promise<AuthResponse> {
    const { data } = await api.post<AuthResponse>('/auth/register', input)
    return data
  },
  async forgotPassword(email: string): Promise<string> {
    const { data } = await api.post<{ message: string }>('/auth/forgot-password', { email })
    return data.message
  },
  async resetPassword(input: ResetPasswordInput): Promise<string> {
    const { data } = await api.post<{ message: string }>('/auth/reset-password', input)
    return data.message
  },
  async updateEmail(email: string): Promise<{ data: User; message: string }> {
    const { data } = await api.put<{ data: User; message: string }>('/auth/email', { email })
    return data
  },
  async resendVerification(): Promise<string> {
    const { data } = await api.post<{ message: string }>('/auth/email/verification-notification')
    return data.message
  },
}
