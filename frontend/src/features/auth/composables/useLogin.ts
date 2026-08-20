import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/features/auth/stores/useAuthStore'
import { ApiError } from '@/shared/api/httpClient'
import type { LoginCredentials } from '@/features/auth/types'

export function useLogin() {
  const auth = useAuthStore()
  const router = useRouter()
  const route = useRoute()

  const isSubmitting = ref(false)
  const generalError = ref<string | null>(null)
  const fieldErrors = ref<Record<string, string[]>>({})

  async function submit(credentials: LoginCredentials): Promise<void> {
    isSubmitting.value = true
    generalError.value = null
    fieldErrors.value = {}

    try {
      await auth.login(credentials)
      const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
      await router.push(redirect)
    } catch (error) {
      if (error instanceof ApiError && error.isValidationError) {
        fieldErrors.value = error.details as Record<string, string[]>
      } else if (error instanceof ApiError) {
        generalError.value = error.message
      } else {
        generalError.value = 'Something went wrong. Please try again.'
      }
    } finally {
      isSubmitting.value = false
    }
  }

  return { isSubmitting, generalError, fieldErrors, submit }
}
