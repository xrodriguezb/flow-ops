import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'
import type { CreateCasePayload } from '@/features/cases/types'

export function useCreateCase() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (payload: CreateCasePayload) => casesApi.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['cases'] })
    },
  })
}
