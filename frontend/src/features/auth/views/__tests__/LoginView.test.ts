import { createPinia, setActivePinia } from 'pinia'
import { mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import LoginView from '@/features/auth/views/LoginView.vue'
import { authApi } from '@/features/auth/api/authApi'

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

describe('LoginView', () => {
  it('submits the typed credentials and redirects on success', async () => {
    vi.mocked(authApi.login).mockResolvedValue({
      id: '1',
      name: 'Dana Whitfield',
      email: 'admin@flowops.test',
      role: 'admin',
    })

    const wrapper = mount(LoginView)

    await wrapper.find('#email').setValue('admin@flowops.test')
    await wrapper.find('#password').setValue('secret-password')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(authApi.login).toHaveBeenCalledWith({ email: 'admin@flowops.test', password: 'secret-password' })
    expect(push).toHaveBeenCalledWith('/')
  })

  it('shows the credential error returned by the API', async () => {
    const { ApiError } = await import('@/shared/api/httpClient')
    vi.mocked(authApi.login).mockRejectedValue(
      new ApiError(422, {
        code: 'VALIDATION_FAILED',
        message: 'The given data was invalid.',
        details: { email: ['These credentials do not match our records.'] },
      }),
    )

    const wrapper = mount(LoginView)

    await wrapper.find('#email').setValue('admin@flowops.test')
    await wrapper.find('#password').setValue('wrong')
    await wrapper.find('form').trigger('submit.prevent')
    await flushPromises()

    expect(wrapper.text()).toContain('These credentials do not match our records.')
  })
})

function flushPromises(): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, 0))
}
