import { httpClient } from '@/shared/api/httpClient'
import type { DirectoryUser } from '@/features/users/types'

export const usersApi = {
  async agents(): Promise<DirectoryUser[]> {
    const response = await httpClient.get<{ data: DirectoryUser[] }>('/api/v1/users', {
      params: { role: 'agent' },
    })
    return response.data.data
  },
}
