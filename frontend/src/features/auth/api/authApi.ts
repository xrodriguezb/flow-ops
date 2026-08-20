import { ensureCsrfCookie, httpClient } from '@/shared/api/httpClient'
import type { AuthenticatedUser, LoginCredentials } from '@/features/auth/types'

export const authApi = {
  async login(credentials: LoginCredentials): Promise<AuthenticatedUser> {
    await ensureCsrfCookie()
    const response = await httpClient.post<{ data: AuthenticatedUser }>('/login', credentials)
    return response.data.data
  },

  async logout(): Promise<void> {
    await httpClient.post('/logout')
  },

  async currentUser(): Promise<AuthenticatedUser> {
    const response = await httpClient.get<{ data: AuthenticatedUser }>('/api/v1/me')
    return response.data.data
  },
}
