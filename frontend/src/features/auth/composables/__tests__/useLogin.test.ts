import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { withSetup } from '@/shared/utils/__tests__/withSetup'
import { useLogin } from '@/features/auth/composables/useLogin'
import { authApi } from '@/features/auth/api/authApi'
import { ApiError } from '@/shared/api/httpClient'

const push = vi.fn()

vi.mock('vue-router', () => ({
  useRouter: () => ({ push }),
  useRoute: () => ({ query: {} }),
}))

vi.mock('@/features/auth/api/authApi', () => ({
  authApi: {
    login: vi.fn(),
    logout: vi.fn(),
    currentUser: vi.fn(),
  },
}))

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
})

describe('useLogin', () => {
  it('redirects to the home page after a successful login', async () => {
    vi.mocked(authApi.login).mockResolvedValue({
      id: '1',
      name: 'Dana Whitfield',
      email: 'admin@flowops.test',
      role: 'admin',
    })

    const [{ submit }] = withSetup(() => useLogin())
    await submit({ email: 'admin@flowops.test', password: 'secret' })

    expect(push).toHaveBeenCalledWith('/')
  })

  it('surfaces field errors from a validation failure', async () => {
    vi.mocked(authApi.login).mockRejectedValue(
      new ApiError(422, {
        code: 'VALIDATION_FAILED',
        message: 'The given data was invalid.',
        details: { email: ['These credentials do not match our records.'] },
      }),
    )

    const [composable] = withSetup(() => useLogin())
    await composable.submit({ email: 'wrong@flowops.test', password: 'bad' })

    expect(composable.fieldErrors.value.email).toEqual(['These credentials do not match our records.'])
    expect(push).not.toHaveBeenCalled()
  })

  it('surfaces a general error for non validation failures', async () => {
    vi.mocked(authApi.login).mockRejectedValue(
      new ApiError(500, { code: 'INTERNAL_ERROR', message: 'Something went wrong. Please try again.' }),
    )

    const [composable] = withSetup(() => useLogin())
    await composable.submit({ email: 'admin@flowops.test', password: 'secret' })

    expect(composable.generalError.value).toBe('Something went wrong. Please try again.')
  })
})
