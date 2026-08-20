import { type MaybeRefOrGetter, toValue } from 'vue'
import { useMutation, useQueryClient } from '@tanstack/vue-query'
import { casesApi } from '@/features/cases/api/casesApi'

export function useAddCaseComment(id: MaybeRefOrGetter<string>) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (body: string) => casesApi.addComment(toValue(id), body),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['cases', toValue(id), 'activity'] })
      queryClient.invalidateQueries({ queryKey: ['cases', toValue(id), 'comments'] })
    },
  })
}
