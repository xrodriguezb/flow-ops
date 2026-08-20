export interface DirectoryUser {
  id: string
  name: string
  role: 'admin' | 'manager' | 'agent'
}
