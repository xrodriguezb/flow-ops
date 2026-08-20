import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authApi } from '@/features/auth/api/authApi'
import type { AuthenticatedUser, LoginCredentials } from '@/features/auth/types'

/**
 * Holds session identity only. Case data, exports and other server records
 * stay in TanStack Query so we never end up with two sources of truth.
 */
export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthenticatedUser | null>(null)
  const status = ref<'idle' | 'checking' | 'authenticated' | 'guest'>('idle')

  const isAuthenticated = computed(() => user.value !== null)
  const role = computed(() => user.value?.role ?? null)

  async function login(credentials: LoginCredentials): Promise<void> {
    user.value = await authApi.login(credentials)
    status.value = 'authenticated'
  }

  async function logout(): Promise<void> {
    await authApi.logout()
    user.value = null
    status.value = 'guest'
  }

  async function restoreSession(): Promise<void> {
    status.value = 'checking'
    try {
      user.value = await authApi.currentUser()
      status.value = 'authenticated'
    } catch {
      user.value = null
      status.value = 'guest'
    }
  }

  function clear(): void {
    user.value = null
    status.value = 'guest'
  }

  return { user, status, isAuthenticated, role, login, logout, restoreSession, clear }
})
