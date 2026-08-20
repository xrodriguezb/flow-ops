export type UserRole = 'admin' | 'manager' | 'agent'

export interface AuthenticatedUser {
  id: string
  name: string
  email: string
  role: UserRole
}

export interface LoginCredentials {
  email: string
  password: string
}
