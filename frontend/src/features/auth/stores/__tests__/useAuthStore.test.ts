import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'
import { authApi } from '@/features/auth/api/authApi'

vi.mock('@/features/auth/api/authApi', () => ({
  authApi: {
    login: vi.fn(),
    logout: vi.fn(),
    currentUser: vi.fn(),
  },
}))

const user = { id: '1', name: 'Dana Whitfield', email: 'admin@flowops.test', role: 'admin' as const }

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
})

describe('useAuthStore', () => {
  it('marks the user authenticated after a successful login', async () => {
    vi.mocked(authApi.login).mockResolvedValue(user)

    const store = useAuthStore()
    await store.login({ email: user.email, password: 'secret' })

    expect(store.isAuthenticated).toBe(true)
    expect(store.role).toBe('admin')
  })

  it('clears the user on logout', async () => {
    vi.mocked(authApi.login).mockResolvedValue(user)
    vi.mocked(authApi.logout).mockResolvedValue(undefined)

    const store = useAuthStore()
    await store.login({ email: user.email, password: 'secret' })
    await store.logout()

    expect(store.isAuthenticated).toBe(false)
    expect(store.user).toBeNull()
  })

  it('falls back to guest status when the session cannot be restored', async () => {
    vi.mocked(authApi.currentUser).mockRejectedValue(new Error('unauthenticated'))

    const store = useAuthStore()
    await store.restoreSession()

    expect(store.status).toBe('guest')
    expect(store.isAuthenticated).toBe(false)
  })
})
