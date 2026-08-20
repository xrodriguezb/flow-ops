import { type MaybeRefOrGetter, toValue } from 'vue'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'

/**
 * One mutation per workflow action, all sharing the same invalidation:
 * the case detail and the case list both need to reflect the new
 * status and SLA state after any action succeeds.
 */
export function useCaseWorkflow(id: MaybeRefOrGetter<string>) {
  const queryClient = useQueryClient()

  function invalidate(): Promise<void> {
    return queryClient.invalidateQueries({ queryKey: ['cases'] })
  }

  const assign = useMutation({
    mutationFn: (agentId: string) => casesApi.assign(toValue(id), agentId),
    onSuccess: invalidate,
  })

  const start = useMutation({
    mutationFn: () => casesApi.start(toValue(id)),
    onSuccess: invalidate,
  })

  const escalate = useMutation({
    mutationFn: (reason: string) => casesApi.escalate(toValue(id), reason),
    onSuccess: invalidate,
  })

  const resolve = useMutation({
    mutationFn: (resolution: string) => casesApi.resolve(toValue(id), resolution),
    onSuccess: invalidate,
  })

  const reopen = useMutation({
    mutationFn: (reason: string) => casesApi.reopen(toValue(id), reason),
    onSuccess: invalidate,
  })

  const close = useMutation({
    mutationFn: () => casesApi.close(toValue(id)),
    onSuccess: invalidate,
  })

  return { assign, start, escalate, resolve, reopen, close }
}
