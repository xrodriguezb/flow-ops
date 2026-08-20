import { useQuery } from '@tanstack/vue-query'
import { usersApi } from '@/features/users/api/usersApi'

export function useAgents(enabled = true) {
  return useQuery({
    queryKey: ['users', 'agents'],
    queryFn: () => usersApi.agents(),
    enabled,
  })
}
