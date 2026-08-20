import axios, { AxiosError } from 'axios'

export interface ApiErrorPayload {
  code: string
  message: string
  details?: Record<string, unknown>
}

export class ApiError extends Error {
  readonly code: string
  readonly status: number
  readonly details: Record<string, unknown>

  constructor(status: number, payload: ApiErrorPayload) {
    super(payload.message)
    this.name = 'ApiError'
    this.code = payload.code
    this.status = status
    this.details = payload.details ?? {}
  }

  get isValidationError(): boolean {
    return this.status === 422
  }

  get isUnauthorized(): boolean {
    return this.status === 401
  }

  get isForbidden(): boolean {
    return this.status === 403
  }
}

const baseURL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000'

export const httpClient = axios.create({
  baseURL,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
  },
})

export type UnauthorizedHandler = () => void

let unauthorizedHandler: UnauthorizedHandler | null = null

export function onUnauthorized(handler: UnauthorizedHandler): void {
  unauthorizedHandler = handler
}

httpClient.interceptors.response.use(
  (response) => response,
  (error: AxiosError<{ error: ApiErrorPayload }>) => {
    const status = error.response?.status ?? 0
    const payload = error.response?.data?.error

    if (status === 401 && unauthorizedHandler) {
      unauthorizedHandler()
    }

    if (payload) {
      return Promise.reject(new ApiError(status, payload))
    }

    return Promise.reject(
      new ApiError(status, {
        code: 'NETWORK_ERROR',
        message: error.message || 'Could not reach the FlowOps API.',
      }),
    )
  },
)

export async function ensureCsrfCookie(): Promise<void> {
  await httpClient.get('/sanctum/csrf-cookie')
}
